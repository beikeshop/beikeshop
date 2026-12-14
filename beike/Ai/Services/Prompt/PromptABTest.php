<?php

namespace Beike\Ai\Services\Prompt;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 提示词 A/B 测试
 */
class PromptABTest
{
    /**
     * 提示词管理器
     */
    protected PromptManager $promptManager;

    /**
     * 实验缓存
     */
    protected array $experiments = [];

    public function __construct(PromptManager $promptManager)
    {
        $this->promptManager = $promptManager;
    }

    /**
     * 创建实验
     */
    public function createExperiment(
        string $promptName,
        string $variantAVersion,
        string $variantBVersion,
        float $trafficSplit = 0.5
    ): string {
        $experimentId = 'exp_' . Str::random(12);

        DB::table('ai_prompt_ab_tests')->insert([
            'experiment_id'     => $experimentId,
            'prompt_name'       => $promptName,
            'variant_a_version' => $variantAVersion,
            'variant_b_version' => $variantBVersion,
            'traffic_split'     => $trafficSplit,
            'status'            => 'running',
            'metrics'           => json_encode([
                'variant_a' => ['count' => 0, 'success' => 0, 'total_time' => 0],
                'variant_b' => ['count' => 0, 'success' => 0, 'total_time' => 0],
            ]),
            'started_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $experimentId;
    }

    /**
     * 分配变体
     */
    public function assignVariant(string $promptName, string $userId): string
    {
        // 查找正在运行的实验
        $experiment = DB::table('ai_prompt_ab_tests')
            ->where('prompt_name', $promptName)
            ->where('status', 'running')
            ->first();

        if (! $experiment) {
            // 没有实验，返回最新版本
            return 'latest';
        }

        // 使用一致性哈希分配变体
        $hash  = crc32($userId . $experiment->experiment_id);
        $ratio = ($hash % 10000) / 10000;

        $variant = $ratio < $experiment->traffic_split ? 'a' : 'b';
        $version = $variant === 'a' ? $experiment->variant_a_version : $experiment->variant_b_version;

        // 缓存分配结果
        $cacheKey = "ab_test_{$experiment->experiment_id}_{$userId}";
        Cache::put($cacheKey, $variant, 3600);

        return $version;
    }

    /**
     * 记录指标
     */
    public function recordMetric(
        string $promptName,
        string $userId,
        string $metric,
        float $value
    ): void {
        // 查找实验
        $experiment = DB::table('ai_prompt_ab_tests')
            ->where('prompt_name', $promptName)
            ->where('status', 'running')
            ->first();

        if (! $experiment) {
            return;
        }

        // 获取变体
        $cacheKey = "ab_test_{$experiment->experiment_id}_{$userId}";
        $variant  = Cache::get($cacheKey, 'a');

        // 更新指标
        $metrics    = json_decode($experiment->metrics, true);
        $variantKey = "variant_{$variant}";

        if ($metric === 'execution') {
            $metrics[$variantKey]['count']++;
        } elseif ($metric === 'success') {
            $metrics[$variantKey]['success']++;
        } elseif ($metric === 'time') {
            $metrics[$variantKey]['total_time'] += $value;
        }

        DB::table('ai_prompt_ab_tests')
            ->where('experiment_id', $experiment->experiment_id)
            ->update([
                'metrics'    => json_encode($metrics),
                'updated_at' => now(),
            ]);
    }

    /**
     * 获取实验结果
     */
    public function getResults(string $experimentId): array
    {
        $experiment = DB::table('ai_prompt_ab_tests')
            ->where('experiment_id', $experimentId)
            ->first();

        if (! $experiment) {
            return [];
        }

        $metrics = json_decode($experiment->metrics, true);

        $controlStats  = $this->calculateStats($metrics['variant_a']);
        $variantStats  = $this->calculateStats($metrics['variant_b']);
        $controlRate   = $controlStats['success_rate'];
        $controlN      = $controlStats['count'];
        $variantRate   = $variantStats['success_rate'];
        $variantN      = $variantStats['count'];

        // z-test for statistical significance
        $zScore        = $this->calculateZTest($controlRate, $controlN, $variantRate, $variantN);
        $isSignificant = abs($zScore) > 1.96;

        // 计算统计指标
        $results = [
            'experiment_id'             => $experimentId,
            'prompt_name'               => $experiment->prompt_name,
            'status'                    => $experiment->status,
            'started_at'                => $experiment->started_at,
            'variant_a'                 => $controlStats,
            'variant_b'                 => $variantStats,
            'z_score'                   => $zScore,
            'statistically_significant' => $isSignificant,
        ];

        // 计算提升
        if ($results['variant_a']['success_rate'] > 0) {
            $results['improvement'] = [
                'success_rate'       => ($results['variant_b']['success_rate'] - $results['variant_a']['success_rate'])                                 / $results['variant_a']['success_rate'] * 100,
                'avg_time'           => $results['variant_a']['avg_time'] > 0 ? ($results['variant_b']['avg_time'] - $results['variant_a']['avg_time']) / $results['variant_a']['avg_time']     * 100 : 0,
            ];
            $results['improvement_percent'] = $results['improvement']['success_rate'];
        }

        return $results;
    }

    /**
     * 激活获胜变体
     */
    public function activateWinner(string $experimentId): string
    {
        $results = $this->getResults($experimentId);

        if (empty($results)) {
            throw new \RuntimeException("Experiment not found: {$experimentId}");
        }

        if (! $results['statistically_significant']) {
            throw new \RuntimeException('Not statistically significant');
        }

        $winner = $results['improvement_percent'] > 0 ? 'B' : 'A';

        DB::table('ai_prompt_ab_tests')
            ->where('experiment_id', $experimentId)
            ->update([
                'status'     => 'completed',
                'winner'     => $winner,
                'ended_at'   => now(),
                'updated_at' => now(),
            ]);

        return $winner;
    }

    /**
     * 计算两组比例的 z 检验统计量
     */
    protected function calculateZTest(float $p1, int $n1, float $p2, int $n2): float
    {
        if ($n1 === 0 || $n2 === 0) {
            return 0;
        }

        $p  = ($p1 * $n1 + $p2 * $n2) / ($n1 + $n2);
        $se = sqrt($p * (1 - $p) * (1 / $n1 + 1 / $n2));

        if ($se == 0) {
            return 0;
        }

        return ($p1 - $p2) / $se;
    }

    /**
     * 停止实验
     */
    public function stopExperiment(string $experimentId): void
    {
        DB::table('ai_prompt_ab_tests')
            ->where('experiment_id', $experimentId)
            ->update([
                'status'     => 'completed',
                'ended_at'   => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * 获取所有实验
     */
    public function getExperiments(?string $promptName = null): array
    {
        $query = DB::table('ai_prompt_ab_tests');

        if ($promptName) {
            $query->where('prompt_name', $promptName);
        }

        return $query->orderBy('created_at', 'desc')->get()->toArray();
    }

    /**
     * 计算统计指标
     */
    protected function calculateStats(array $data): array
    {
        $count     = $data['count']          ?? 0;
        $success   = $data['success']        ?? 0;
        $totalTime = $data['total_time']     ?? 0;

        return [
            'count'        => $count,
            'success'      => $success,
            'success_rate' => $count     > 0 ? $success         / $count : 0,
            'avg_time'     => $count     > 0 ? $totalTime       / $count : 0,
        ];
    }
}
