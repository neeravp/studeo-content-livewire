<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/content-livewire-gallery'));

Route::get('/_harness/login/{actor}', function (string $actor) {
    session()->put('harness_actor_id', $actor);

    return response()->json(['actor' => $actor]);
});

Route::get('/_harness/logout', function () {
    session()->forget('harness_actor_id');
    session()->forget('harness_denied_abilities');
    session()->forget('harness_allowed_abilities');
    session()->forget('harness_csp');
    session()->forget('harness_image_max_bytes');

    return response()->json(['actor' => null]);
});

Route::get('/_harness/csp-on', function () {
    session()->put('harness_csp', true);

    return response()->json(['csp' => true]);
});

Route::get('/_harness/csp-off', function () {
    session()->forget('harness_csp');

    return response()->json(['csp' => false]);
});

Route::get('/_harness/deny/{ability}', function (string $ability) {
    $denied = session()->get('harness_denied_abilities', []);
    $list = is_array($denied) ? $denied : [];

    if (! in_array($ability, $list, true)) {
        $list[] = $ability;
    }

    session()->put('harness_denied_abilities', $list);

    return response()->json(['denied' => $list]);
});

Route::get('/_harness/allow-only/{abilities}', function (string $abilities) {
    $list = $abilities === 'none'
        ? []
        : array_values(array_filter(array_map('trim', explode(',', $abilities))));

    session()->forget('harness_denied_abilities');
    session()->put('harness_allowed_abilities', $list);

    return response()->json(['allowed' => $list]);
});

Route::get('/_harness/allow-all', function () {
    session()->forget('harness_denied_abilities');
    session()->forget('harness_allowed_abilities');

    return response()->json(['denied' => []]);
});

Route::get('/_harness/image-max-bytes/{bytes}', function (int $bytes) {
    session()->put('harness_image_max_bytes', max(1, $bytes));

    return response()->json(['max_bytes' => max(1, $bytes)]);
});

Route::get('/_harness/image-max-bytes-clear', function () {
    session()->forget('harness_image_max_bytes');

    return response()->json(['max_bytes' => null]);
});
