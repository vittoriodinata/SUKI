<?php

namespace App\Http\Requests;

use App\Models\Competition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWinnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $competition = $this->route('competition');
        return $competition instanceof Competition && $this->user()?->can('declareWinner', $competition);
    }

    public function rules(): array
    {
        $competition = $this->route('competition');
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('registrations', 'user_id')->where(fn ($query) => $query->where('competition_id', $competition?->id)->whereIn('status', ['confirmed','registered','accepted'])),
                Rule::unique('winners', 'user_id')->where(fn ($query) => $query->where('competition_id', $competition?->id)),
            ],
            'rank' => ['required', 'integer', 'min:1', 'max:999'],
            'team_name' => ['nullable', 'string', 'max:180'],
            'members' => ['nullable', 'string', 'max:2000'],
            'award' => ['nullable', 'string', 'max:180'],
        ];
    }
}
