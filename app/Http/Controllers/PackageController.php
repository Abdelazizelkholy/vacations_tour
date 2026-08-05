<?php

namespace App\Http\Controllers;

use App\Models\Package;

class PackageController extends Controller
{
    public function show(Package $package)
    {
        $package->load('category');

        $paymentMethods = [
            [
                'icon' => 'heroicon-o-building-library',
                'label' => 'CIB',
                'value' => 'EGP 100044469458',
            ],
            [
                'icon' => 'heroicon-o-device-phone-mobile',
                'label' => __('حساب انستاباي (رقم الموبايل)'),
                'value' => '01127435611',
            ],
            [
                'icon' => 'heroicon-o-at-symbol',
                'label' => 'Instapay',
                'value' => 'ahmed.salim11',
            ],
        ];

        return view('packages.show', compact('package', 'paymentMethods'));
    }
}
