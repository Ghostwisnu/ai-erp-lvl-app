<?php

use App\Services\PoCalculator;

it('menghitung subtotal baris = qty × price (2 desimal)', function () {
    expect(PoCalculator::lineSubtotal(10.5, 50000))
        ->toBe('525000.00')
        ->and(PoCalculator::lineSubtotal('3.25', '12000'))->toBe('39000.00');
});

it('menghitung subtotal, tax, total, total_idr server-side', function () {
    // subtotal 100000, PPN 11%, kurs 16000.
    $totals = PoCalculator::totals(100000, 11, 16000);

    expect($totals['subtotal'])->toBe('100000.00')
        ->and($totals['tax_amount'])->toBe('11000.00')
        ->and($totals['total'])->toBe('111000.00')
        ->and($totals['total_idr'])->toBe('1776000000.00');
});

it('memvalidasi transisi status PO yang diizinkan (D10)', function () {
    expect(PoCalculator::canTransition('draft', 'submitted'))->toBeTrue()
        ->and(PoCalculator::canTransition('submitted', 'approved'))->toBeTrue()
        ->and(PoCalculator::canTransition('submitted', 'rejected'))->toBeTrue()
        ->and(PoCalculator::canTransition('approved', 'partially_received'))->toBeTrue()
        ->and(PoCalculator::canTransition('partially_received', 'received'))->toBeTrue()
        ->and(PoCalculator::canTransition('received', 'closed'))->toBeTrue()
        // transisi tidak sah
        ->and(PoCalculator::canTransition('draft', 'approved'))->toBeFalse()
        ->and(PoCalculator::canTransition('received', 'submitted'))->toBeFalse();
});
