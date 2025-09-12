<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

class WithdrawRequest extends FormRequest {
    public function authorize() { return true; }
    public function rules() {
        return [
            'amount' => 'required|numeric|min:1',
            'method' => 'required|string' // e.g. bank_transfer, paypal (implement provider later)
        ];
    }
}
