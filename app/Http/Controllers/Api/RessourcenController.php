<?php

namespace App\Http\Controllers\Api;

use App\Schnittstelle\Ressourcen;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Listen und Einzelabfragen der öffentlichen Tabellen (App\Schnittstelle\Ressourcen). */
final class RessourcenController
{
    public function index(Request $request): JsonResponse|Response
    {
        $resource = $this->resource($request);
        $definition = Ressourcen::ALL[$resource];
        $query = Ressourcen::query($resource);
        foreach ($definition['filters'] as $filter) {
            $value = $request->query($filter);
            if ($value === null || $value === '') {
                continue;
            }
            if (! is_string($value) || (str_ends_with($filter, '_id') && ! Str::isUuid($value))) {
                throw ProblemException::common(422, 'validation_failed', "Der Wert für «{$filter}» ist ungültig.");
            }
            $query->where($filter, $value);
        }
        $search = $request->query('q');
        if (isset($definition['search']) && is_string($search) && trim($search) !== '') {
            $query->whereLike($definition['search'], '%'.addcslashes(trim($search), '%_\\').'%');
        }
        $page = CursorPagination::paginate($query, $request, $definition['sort'], $definition['default']);

        return ETag::publicJson($request, [...$page, 'data' => Ressourcen::present($resource, collect($page['data']))]);
    }

    public function show(Request $request, string $id): JsonResponse|Response
    {
        $resource = $this->resource($request);
        $row = Str::isUuid($id) ? Ressourcen::query($resource)->where('id', $id)->first() : null;
        abort_if($row === null, 404);

        return ETag::publicJson($request, ['data' => Ressourcen::present($resource, collect([$row]))[0]]);
    }

    private function resource(Request $request): string
    {
        return explode('/', $request->path())[2];
    }
}
