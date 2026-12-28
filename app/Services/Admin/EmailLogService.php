<?php

namespace App\Services\Admin;

use App\Jobs\Admin\ResendLoggedEmail;
use App\Mail\Admin\LoggedEmail;
use App\Models\EmailLog;
use App\Repositories\Admin\EmailLogRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class EmailLogService
{
    public function __construct(private EmailLogRepository $logs) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->logs->paginate($filters);
    }

    public function find(int $id): EmailLog
    {
        return $this->logs->find($id);
    }

    public function delete(int $id): void
    {
        $this->logs->delete($id);
    }

    public function resend(int $id): void
    {
        $log = $this->logs->find($id);
        Validator::make(['email' => $log->email_to, 'subject' => $log->subject], ['email' => ['required', 'email', 'max:254'], 'subject' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/']])->validate();
        ResendLoggedEmail::dispatch($id)->onConnection('database');
    }

    public function deliver(int $id): void
    {
        $log = $this->logs->find($id);
        Validator::make(['email' => $log->email_to, 'subject' => $log->subject], ['email' => ['required', 'email', 'max:254'], 'subject' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/']])->validate();
        Mail::to($log->email_to)->send(new LoggedEmail($log->subject, $log->description));
    }
}
