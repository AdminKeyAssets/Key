<?php

namespace App\Modules\Lead\Imports;

use App\Modules\Admin\Models\User\Admin;
use App\Modules\Lead\Models\Lead;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class LeadsImport implements ToModel, WithHeadingRow
{
    protected Admin $user;

    /**
     * Valid statuses in the system.
     *
     * @var array
     */
    protected $validStatuses = [
        'New',
        'Not Responding',
        'Communication',
        'Proposal Sent',
        'Refused',
        'Signed',
        'Archieve'
    ];

    public function __construct(Admin $user)
    {
        $this->user = $user;
    }

    /**
     * Define validation rules for each row.
     *
     * The '*' prefix applies the rules to every row in the sheet.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            '*.name'              => ['required'],
            '*.surname'           => ['required'],
            '*.phone'             => ['required'],
            '*.prefix'            => ['required'],
            '*.marketing_channel' => ['required'],
        ];
    }

    /**
     * Create a new Lead model instance for each row.
     *
     * The Excel file should have headings matching these keys:
     * name, surname, phone, email, prefix, status, admin_id, marketing_channel.
     *
     * If a status is provided but doesn't exist in the system, the record will be skipped.
     *
     * @param array $row
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        $status = $row['status'] ?? 'New';
        
        // Skip the record if a status is provided but doesn't exist in the system
        if (isset($row['status']) && !in_array($status, $this->validStatuses)) {
            return null;
        }
        
        $prefix = $row['prefix'] ?? null;
        if ($prefix && substr($prefix, 0, 1) !== '+') {
            $prefix = '+' . $prefix;
        }

        return new Lead([
            'name'              => $row['name'] ?? null,
            'surname'           => $row['surname'] ?? null,
            'phone'             => $row['phone'] ?? null,
            'email'             => $row['email'] ?? null,
            'prefix'            => $prefix,
            'status'            => $status,
            'admin_id'          => $this->user->hasRole('administrator') ? ($row['admin_id'] ?? $this->user->id) : $this->user->id,
            'marketing_channel' => $row['marketing_channel'] ?? null,
        ]);
    }
}
