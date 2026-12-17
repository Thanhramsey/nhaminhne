<?php

namespace App\Profiles;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AccountFields
{
    public const CONTACTS = ['phone_1', 'phone_2', 'facebook', 'zalo', 'tiktok', 'instagram', 'hometown', 'address', 'occupation', 'bio'];

    public const FIELDS = ['name', 'username', 'email', 'birth_on', 'gender', 'nickname', ...self::CONTACTS];

    public const USERNAME_PATTERN = '/\\A[a-z0-9][a-z0-9._-]{2,39}\\z/';

    public static function validate(Request $r, ?int $ignore = null, bool $new = false): array
    {
        abort_if($r->exists('national_id') || $r->exists('clear_national_id'), 422);
        foreach (['username', 'email'] as $field) {
            if ($r->exists($field) && is_string($r->input($field))) {
                $value = strtolower(trim($r->input($field)));
                $r->merge([$field => $value === '' && $field === 'email' ? null : $value]);
            }
        }
        foreach (self::CONTACTS as $field) {
            if ($r->exists($field) && is_string($r->input($field))) {
                $value = trim($r->input($field));
                if (in_array($field, ['phone_1', 'phone_2'], true)) {
                    $value = preg_replace('/[\\s().-]+/u', '', $value);
                }
                $r->merge([$field => $value === '' ? null : $value]);
            }
        }
        $rules = [
            'name' => 'required|string|max:80',
            'username' => [$new ? 'required' : 'sometimes', 'string', 'regex:'.self::USERNAME_PATTERN, Rule::unique('users', 'username')->ignore($ignore)],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignore)],
            'birth_on' => 'sometimes|nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:'.now('Asia/Ho_Chi_Minh')->toDateString(),
            'gender' => 'sometimes|nullable|in:male,female,other,unspecified',
            'nickname' => 'sometimes|nullable|string|max:60',
        ];
        foreach (self::CONTACTS as $field) {
            $rules[$field] = ['sometimes', 'nullable', 'string', match ($field) {
                'phone_1', 'phone_2' => 'regex:/\\A\\+?[0-9]{7,15}\\z/',
                'hometown', 'occupation' => 'max:100',
                'address' => 'max:250',
                'bio' => 'max:500',
                default => 'max:255',
            }];
            if (! in_array($field, ['phone_1', 'phone_2', 'bio'], true)) {
                $rules[$field][] = 'regex:/\\A[^\\x00-\\x1F\\x7F<>]*\\z/u';
            }
        }

        return $r->validate($rules);
    }
}
