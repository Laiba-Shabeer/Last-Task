<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

class TransferRequest extends FormRequest {
    public function authorize() { return true; }
    public function rules() {
        return [
            'to_user_id' => 'required|exists:users,id|different:user_id',
            'amount' => 'required|numeric|min:0.5'
        ];
    }
}
