<?php
require __DIR__.'/../app/Payments/UddoktaPayContract.php';
use App\Payments\UddoktaPayContract as C;
function check(bool $ok): void { if (!$ok) throw new RuntimeException('Contract test failed'); }
$d=['status'=>'COMPLETED','invoice_id'=>'inv1','metadata'=>['order_id'=>'order1'],'transaction_id'=>'tx1','amount'=>'500.00'];
check(C::matches($d,'inv1','order1',50000));
check(C::amount(50001)==='500.01');
foreach (['PENDING','ERROR'] as $s) check(!C::matches(array_replace($d,['status'=>$s]),'inv1','order1',50000));
foreach (['499.99','500.01','5e2','500.001','-500',' 500'] as $a) check(!C::matches(array_replace($d,['amount'=>$a]),'inv1','order1',50000));
check(!C::matches($d,'inv2','order1',50000));
check(!C::matches($d,'inv1','order2',50000));
check(!C::matches(array_replace($d,['transaction_id'=>'']),'inv1','order1',50000));
echo "13 contract checks passed\n";
