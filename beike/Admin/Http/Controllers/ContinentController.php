<?php

namespace Beike\Admin\Http\Controllers;

use Beike\Repositories\ContinentRepo;
use Illuminate\Http\Request;

class ContinentController extends Controller
{
    public function index(Request $request)
    {
        $continents = ContinentRepo::list($request->all());
        $data = compact('continents');

        if ($request->expectsJson()) {
            return json_success(trans('common.success'), $data);
        }

        return view('admin::pages.continents.index', $data);
    }

    public function store(Request $request)
    {
        $continent = ContinentRepo::create($request->all());

        return json_success(trans('common.created_success'), $continent);
    }

    public function update(Request $request, int $id)
    {
        $continent = ContinentRepo::update($id, $request->all());

        return json_success(trans('common.updated_success'), $continent);
    }

    public function destroy(int $id)
    {
        try {
            ContinentRepo::delete($id);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }

        return json_success(trans('common.deleted_success'));
    }
}
