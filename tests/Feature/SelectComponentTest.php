<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;

beforeEach(function () {
    view()->share('errors', new ViewErrorBag);
});

test('it renders a custom select trigger with a search box', function () {
    $html = Blade::render('<x-ui.select name="classroom_id" placeholder="Semua Kelas"><x-ui.option value="1">Kelas X RPL 1</x-ui.option></x-ui.select>');

    expect($html)
        ->toContain('data-select-trigger')
        ->toContain('data-select-search')
        ->toContain('data-select-dropdown')
        ->toContain('data-native-select')
        ->toContain('Semua Kelas')
        ->toContain('Kelas X RPL 1');
});

test('it can disable the search box', function () {
    $html = Blade::render('<x-ui.select name="status" :searchable="false"><x-ui.option value="aktif">Aktif</x-ui.option></x-ui.select>');

    expect($html)
        ->toContain('data-select-trigger')
        ->not->toContain('Cari opsi...');
});

test('it renders hint when there is no error', function () {
    $html = Blade::render('<x-ui.select name="major_id" label="Jurusan" hint="Pilih jurusan"><x-ui.option value="1">RPL</x-ui.option></x-ui.select>');

    expect($html)
        ->toContain('Jurusan')
        ->toContain('Pilih jurusan');
});

test('it renders the validation error instead of the hint', function () {
    $html = Blade::render('<x-ui.select name="major_id" label="Jurusan" hint="Pilih jurusan" error="Jurusan wajib dipilih"><x-ui.option value="1">RPL</x-ui.option></x-ui.select>');

    expect($html)
        ->toContain('Jurusan wajib dipilih')
        ->not->toContain('Pilih jurusan');
});

test('the ui showcase page renders the searchable select', function () {
    $response = $this->get(route('ui.showcase'));

    $response->assertOk();
    $response->assertSee('data-select-trigger', false);
    $response->assertSee('data-select-search', false);
});

test('the datatable per-page filter uses the custom select', function () {
    $html = Blade::render('<x-ui.datatable :headers="[\'ID\']" :perPageOptions="[10, 25]" />');

    expect($html)
        ->toContain('data-select-trigger')
        ->toContain('name="per_page"')
        ->toContain('value="10"')
        ->toContain('value="25"')
        ->toContain('requestSubmit')
        ->not->toContain('Cari opsi...');
});
