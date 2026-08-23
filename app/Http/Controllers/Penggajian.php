<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class Penggajian extends Controller
{
    public function index()
    {
        return view('HRD.penggajian');
    }
}