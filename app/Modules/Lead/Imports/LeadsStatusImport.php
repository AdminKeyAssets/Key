<?php

namespace App\Modules\Lead\Imports;

use App\Modules\Admin\Models\User\Admin;
use App\Modules\Lead\Models\Lead;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class LeadsStatusImport implements ToModel, WithHeadingRow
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
            '*.name' => ['required'],
            '*.surname' => ['required'],
            '*.status' => ['required'],
        ];
    }

    /**
     * Create a new Lead model instance for each row.
     *
     * The Excel file should have headings matching these keys:
     * name, surname, phone, email, prefix, status, admin_id, marketing_channel.
     *
     * If the status doesn't exist in the system, the record will be skipped.
     *
     * @param array $row
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        // Skip the record if status doesn't exist
        if (!in_array($row['status'], $this->validStatuses)) {
            return null;
        }
        
        Lead::ownedBy($this->user)
            ->where('name', $row['name'])
            ->where('surname', $row['surname'])
            ->update(['status' => $row['status']]);

        return null;
    }
}
