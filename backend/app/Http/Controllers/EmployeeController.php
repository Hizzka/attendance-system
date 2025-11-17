<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function nextEmpNo()
    {
        $lastEmpNo = DB::table('users')
            ->orderByDesc('id')
            ->value('emp_no');

        if (preg_match('/EMP(\d+)/', $lastEmpNo, $matches)) {
            $nextNum = intval($matches[1]) + 1;
        } else {
            $nextNum = 1;
        }
        $nextEmpNo = 'EMP' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
        return response()->json(['next_emp_no' => $nextEmpNo]);
    }
}
