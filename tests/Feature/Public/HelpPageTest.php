<?php

test('the help page shows the configured WhatsApp contact', function () {
    config(['spmb.help.whatsapp' => '0812-3456-7890']);

    $this->get(route('help'))
        ->assertOk()
        ->assertSee('Pertanyaan yang sering diajukan')
        ->assertSee('https://wa.me/6281234567890', false);
});

test('without help contacts the page points to the school committee', function () {
    config(['spmb.help' => ['whatsapp' => null, 'phone' => null, 'email' => null, 'address' => null, 'hours' => null]]);

    $this->get(route('help'))
        ->assertOk()
        ->assertSee('Hubungi panitia SPMB di SMP tujuan pilihan pertama Anda')
        ->assertDontSee('wa.me', false);
});
