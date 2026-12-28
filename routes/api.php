<?php

use App\Http\Controllers\Api\EmpfaengerController;
use App\Http\Controllers\Api\ErlassController;
use App\Http\Controllers\Api\HierarchieController;
use App\Http\Controllers\Api\InhaltsController;
use App\Http\Controllers\Api\OpenApiController;
use App\Http\Controllers\Api\PruefauftragController;
use App\Http\Controllers\Api\RessourcenController;
use App\Http\Controllers\Api\SammlungController;
use App\Schnittstelle\Ressourcen;
use Illuminate\Support\Facades\Route;

Route::get('openapi.json', OpenApiController::class)->middleware('throttle:api')->name('api.openapi');

// Beschreibung: openapi/codex-v1.json (Vertrag zuerst; tests/Feature/KonformitaetTest)
Route::prefix('v1')->middleware('throttle:api')->group(function (): void {
    // Lesen: öffentlich, ohne Schlüssel (CX2)
    Route::controller(SammlungController::class)->group(function (): void {
        Route::get('/', 'status');
        Route::get('overview', 'overview');
        Route::get('publishers/{id}/section-tree', 'sectionTree');
        Route::get('embed/{publisher_key}', 'embed');
        Route::get('matrix', 'matrix');
        Route::get('legal-changes', 'legalChanges');
    });
    Route::controller(ErlassController::class)->group(function (): void {
        Route::get('legal-acts/{id}/versions', 'versions');
        Route::get('legal-acts/{id}/differences', 'differences');
        Route::get('act-versions/{id}/text', 'text');
        Route::get('act-versions/{id}/file', 'file');
        Route::get('search', 'search');
        Route::get('citations/resolution', 'citation');
    });
    Route::controller(HierarchieController::class)->prefix('norm-hierarchies')->group(function (): void {
        Route::get('by-key/{key}', 'show');
        Route::get('by-key/{key}/versions', 'versions');
        Route::get('by-key/{key}/versions/{number}', 'version');
        Route::get('{id}/suggestions', 'suggestions')->middleware('eduksx.service-token:codex:content_imports.read');
        Route::get('{id}/publishers/{publisher_key}', 'publisher');
    });
    Route::get('content-exports', [InhaltsController::class, 'export'])->name('api.export');
    Route::get('publishers/{key}/notification-recipients', [EmpfaengerController::class, 'index'])->middleware('eduksx.service-token:codex:change_review_items.read');
    Route::put('publishers/{key}/notification-recipients', [EmpfaengerController::class, 'replace'])->middleware('eduksx.service-token:codex:change_review_items.write');
    Route::controller(PruefauftragController::class)->group(function (): void {
        Route::middleware('eduksx.service-token:codex:change_review_items.read')->group(function (): void {
            Route::get('change-review-items', 'index');
            Route::get('change-review-items/{id}', 'show');
        });
        Route::patch('change-review-items/{id}', 'update')->middleware('eduksx.service-token:codex:change_review_items.write');
        Route::put('publishers/{publisher_key}/mandatory-documents/{document_key}/relevance', 'relevance')->middleware('eduksx.service-token:codex:mandatory_document_assessments.write');
    });
    foreach (array_keys(Ressourcen::ALL) as $resource) {
        Route::get($resource, [RessourcenController::class, 'index']);
        Route::get("{$resource}/{id}", [RessourcenController::class, 'show']);
    }

    // Liefern: nur mit Dienstkonto, Ergebnis ist immer ein Entwurf (CDX-F-23)
    Route::controller(InhaltsController::class)->group(function (): void {
        Route::middleware('eduksx.service-token:codex:content_imports.read')->group(function (): void {
            Route::get('content-imports', 'index');
            Route::get('content-imports/{id}', 'show');
        });
        Route::middleware('eduksx.service-token:codex:content_imports.write')->group(function (): void {
            Route::post('content-imports/bundle', 'bundle');
            Route::post('content-imports/file', 'file');
            Route::post('content-imports/{id}/application', 'apply');
            foreach (['norm-hierarchies', 'parent-guide-topics', 'mandatory-documents'] as $resource) {
                Route::put("{$resource}/by-key/{key}", 'put');
            }
            foreach (['norm-hierarchies', 'parent-guide-topics'] as $resource) {
                Route::delete("{$resource}/by-key/{key}", 'destroy');
            }
        });
    });
});
