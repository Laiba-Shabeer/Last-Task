<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MeetingRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array {
        return [
            'title' => 'required|string|max:200',
            'description' => 'sometimes|nullable|string',
            // participants is array of user ids
            'participants' => 'sometimes|array',
            'participants.*' => 'exists:users,id',
            'starts_at' => 'required|date_format:Y-m-d H:i:s',
            'ends_at' => 'required|date_format:Y-m-d H:i:s|after:starts_at',
            'status' => 'sometimes|in:scheduled,canceled,completed'
        ];
    }
}
