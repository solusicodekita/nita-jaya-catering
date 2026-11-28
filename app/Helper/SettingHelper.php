<?php

namespace App\Helper;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingHelper
{
    public static function getSetting()
    {
        $settings = \App\Models\SettingWebsite::get()->first();
        return $settings;
    }

    public static function getDisable()
    {
        $start = '00:00:00';
        $end = '24:00:00';
        $button = Carbon::now()->between($start, $end) ? NULL : 'disabled';
        return $button;
    }

    public static function getDay()
    {
        $day = \App\Models\Transaction::with('customer')->where([
			['customer_id', Auth::user()->id],
			['status', 'PENDING'],
			['type', 'katering'],
		])->latest('id')->first();

        // $today = $day->tgl_pesanan;
        // $dd = Carbon::parse($today)->format('d');
        // $mm = Carbon::parse($today)->format('M');
        // $yyyy = Carbon::parse($today)->format('Y');
        // $hh = Carbon::parse($today)->format('H');
        // $m = Carbon::parse($today)->format('i');

        // $tgl_pesanan = $yyyy.'-'.$mm.'-'.$dd.'T'.$hh.':'.$m;
        // return $tgl_pesanan;

        // $day = \App\Models\Transaction::where('customer_id', Auth()->user()->id)->where('status', 'Pending')->where('tgl_penerimaan', '=', NULL)->latest('id')->get()->first();
        return $day;
    }

    public static function getTransaction()
    {
        $data_tr = \App\Models\Transaction::with('customer')->where([
			['customer_id', Auth::user()->id],
			['status', 'PENDING'],
			// ['id', $id],
		])->first();
        // $data_tr = \App\Models\Transaction::where('customer_id', Auth()->user()->id)->where('status', 'Pending')->where('tgl_penerimaan', '=', NULL)->latest('id')->get()->first();
        return $data_tr;
    }

    public function upload(Request $request)
    {
        // Snippet Code for Validation Image Start
        $request->validate([
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);
        // Snippet Code End

        if ($avatar = $request->file('avatar')) {
            $destinationPath = 'images/avatar/';
            $profileImage = date('YmdHis') . "." . $avatar->getClientOriginalExtension();
            $avatar->move($destinationPath, $profileImage);
            $input['avatar'] = $profileImage;
            $user = User::findOrFail(Auth::user()->id);
            $user->update($input);
        }

        return redirect()->back()->with('success', 'Upload photo profile berhasil ditambahkan!');
    }

    public function getTotal(Request $request, $total)
    {
        $total_price = $total+($total*(10/100));
        return $total_price;
    }

    public static function midtrans_api()
    {
        $midtrans_sanbox     = env('MIDTRANS_SANDBOX');
        $midtrans_production = env('MIDTRANS_PRODUCTION');
        $midtrans_mode       = env('MIDTRANS_MODE');

        if($midtrans_mode == 'sanbox'){
            return $midtrans_sanbox;
        }
        if($midtrans_mode == 'production'){
            return $midtrans_production;
        }
    }

    public static function parseIdNumber($val)
    {
        if (is_null($val) || $val === '') {
            return 0.0;
        }
        if (is_int($val) || is_float($val)) {
            return (float)$val;
        }

        $val = trim((string)$val);
        $val = str_replace(['Rp', 'rp', 'RP', ' '], '', $val);
        if ($val === '') {
            return 0.0;
        }

        if (strpos($val, ',') !== false) {
            $val = str_replace('.', '', $val);
            $val = str_replace(',', '.', $val);
            return (float)$val;
        }

        if (substr_count($val, '.') > 1) {
            $val = str_replace('.', '', $val);
            return (float)$val;
        }

        if (strpos($val, '.') !== false) {
            $parts = explode('.', $val);
            if (count($parts) == 2 && strlen($parts[1]) == 3 && strlen($parts[0]) >= 1 && strlen($parts[0]) <= 3) {
                $val = str_replace('.', '', $val);
            }
        }

        return (float)$val;
    }

    public static function parseQuantity($val)
    {
        if (is_null($val) || $val === '') {
            return 0.0;
        }
        if (is_int($val) || is_float($val)) {
            return (float)$val;
        }

        $val = trim((string)$val);
        $val = preg_replace('/[^\d\.,\-]/', '', $val);
        if ($val === '' || $val === '-') {
            return 0.0;
        }

        // Jika ada titik dan koma sekaligus (misal 1.250,50 atau 1,250.50)
        if (strpos($val, '.') !== false && strpos($val, ',') !== false) {
            if (strrpos($val, ',') > strrpos($val, '.')) {
                // Format Indonesia: 1.250,50 -> 1250.50
                $val = str_replace('.', '', $val);
                $val = str_replace(',', '.', $val);
            } else {
                // Format Standar/US: 1,250.50 -> 1250.50
                $val = str_replace(',', '', $val);
            }
            return (float)$val;
        }

        // Jika hanya ada koma (misal: '47,01' atau '150,11')
        if (strpos($val, ',') !== false) {
            if (substr_count($val, ',') > 1) {
                // Lebih dari 1 koma sebagai pemisah ribuan
                $val = str_replace(',', '', $val);
            } else {
                // 1 koma sebagai pemisah desimal
                $val = str_replace(',', '.', $val);
            }
            return (float)$val;
        }

        // Jika hanya ada titik (misal: '47.009' atau '1.000.000')
        if (strpos($val, '.') !== false) {
            if (substr_count($val, '.') > 1) {
                // Lebih dari 1 titik sebagai pemisah ribuan
                $val = str_replace('.', '', $val);
            }
            // 1 titik di quantity SELALU diperlakukan sebagai desimal (jangan hapus titik 3 digit)
            return (float)$val;
        }

        return (float)$val;
    }
}
