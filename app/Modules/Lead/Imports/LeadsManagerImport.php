<?php

namespace App\Modules\Lead\Imports;

use App\Modules\Admin\Models\User\Admin;
use App\Modules\Lead\Models\Lead;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class LeadsManagerImport implements ToModel, WithHeadingRow
{
    protected Admin $user;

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
            '*.manager_name' => ['required'],
            '*.manager_surname' => ['required'],
        ];
    }

    /**
     * Create a new Lead model instance for each row.
     *
     * The Excel file should have headings matching these keys:
     * name, surname, phone, email, prefix, status, admin_id, marketing_channel.
     *
     * @param array $row
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        $manager = Admin::where('name', $row['manager_name'])
            ->where('surname', $row['manager_surname'])
            ->first();

        Lead::ownedBy($this->user)
            ->where('name', $row['name'])
            ->where('surname', $row['surname'])
            ->update(['admin_id' => $manager ? $manager->id : null]);

        return null;
    }
}
