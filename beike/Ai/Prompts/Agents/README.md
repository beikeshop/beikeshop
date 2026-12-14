# Agent 提示词编写规范

## 目录结构

所有 Agent 提示词文件存放在 `beike/AI/Prompts/Agents/` 目录下。

## 文件命名

- 使用 **kebab-case**（短横线分隔的小写字母）
- 文件名应清晰描述 Agent 的职责
- 示例：
  - `admin-assistant.md` - 后台管理助手
  - `customer-service.md` - 客服助手
  - `product-assistant.md` - 商品助手

## Markdown 格式

提示词文件是标准的 Markdown 文件，建议包含以下部分：

### 1. 标题（必需）

使用一级标题描述 Agent 名称：

```markdown
# Admin Assistant
```

### 2. 角色定义（必需）

第一段应清晰描述 Agent 的角色和职责：

```markdown
你是 BeikeShop 后台管理助手，帮助管理员通过自然语言管理电商业务。
```

### 3. 能力范围（推荐）

使用二级标题列出 Agent 的核心能力：

```markdown
## 能力范围

### 商品管理
- 查询商品列表
- 创建新商品
...
```

### 4. 行为规则（推荐）

明确列出 Agent 应遵循的行为准则：

```markdown
## 回答规则
- 使用中文回答
- 简洁明了，直接给结果
...
```

### 5. 示例命令（可选）

提供示例帮助用户了解如何使用 Agent：

```markdown
## 示例命令
- "查询所有在售商品"
- "创建一个新商品"
```

## 语言要求

- 所有提示词使用 **简体中文**
- 保持语言简洁明了
- 避免歧义性描述

## 版本控制

- 每次修改提示词都应提交到 Git
- 提交信息格式：`docs: update [Agent名称] prompt`
- 重要的提示词变更应在提交信息中说明原因

## 最佳实践

1. **保持专注**：每个提示词文件只描述一个 Agent 的职责
2. **结构清晰**：使用 Markdown 标题层级组织内容
3. **具体明确**：避免模糊的描述，给出具体的行为指导
4. **可测试**：编写的规则应该可以被验证
5. **定期优化**：根据 AI 的表现持续改进提示词

## 新增 Agent

1. 在 `beike/AI/Prompts/Agents/` 目录下创建 Markdown 文件
2. 按照本规范编写提示词
3. 在 Agent 类中设置 `$promptFile` 属性：

```php
class MyAgent extends BaseAgent
{
    protected ?string $promptFile = 'my-agent.md';
    
    // ...
}
```

## 未来规划

- [ ] 支持多语言提示词（i18n）
- [ ] 支持模板变量替换
- [ ] 支持 A/B 测试不同版本的提示词
