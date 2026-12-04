<?php

namespace App\Models;

use App\Models\Address\Village;
use App\Models\Auth\PermissionUser;
use App\Models\Auth\Role;
use App\Models\Auth\UserBranch;
use App\Models\Core\Branch;
use App\Models\Learning\Enrollment;
use App\Models\Learning\LessonProgress;
use App\Models\Learning\QuizAttempt;
use App\Models\Learning\WritingSubmission;
use App\Notifications\Auth\ResetPasswordNotification;
use App\Traits\TracksUserActions;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laratrust\Contracts\LaratrustUser;
use Laratrust\Traits\HasRolesAndPermissions;
use Laravel\Passport\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class User extends Authenticatable implements LaratrustUser
{
    use \App\Models\Concerns\ScopesBranch;
    use HasApiTokens, HasFactory, LogsActivity, Notifiable, TracksUserActions;
    use HasRolesAndPermissions {
        hasPermission as protected laratrustHasPermission;
    }

    /**
     * Super users (is_super = true) are allowed every permission. Laratrust's
     * `permission:` route middleware and isAbleTo() both go through here.
     */
    public function hasPermission(
        string|array|\BackedEnum $permission,
        mixed $team = null,
        bool $requireAll = false
    ): bool {
        if ($this->is_super) {
            return true;
        }

        return $this->laratrustHasPermission($permission, $team, $requireAll);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name_kh',
        'name_en',
        'email',
        'password',
        'username',
        'is_super',
        'is_active',
        'manage_branch',
        'branch_id',
        'role_id',
        'gender',
        'contact',
        'national_id_number',
        'national_id_issue_date',
        'join_date',
        'village_code',
        'dob',
        'default_part',
        'level_id',
        'image_path',
        'parent_user_id',
        'type',
        'last_login',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'deleted_at',
        'created_at',
        'updated_at',
        'deleted_by',
        'created_by',
        'updated_by',
        'telegram_chat_id', // the student's Telegram chat (T72): never sent to the browser
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'telegram_connected_at' => 'datetime',
        'telegram_reminders' => 'boolean',
        'last_reminded_on' => 'date',
    ];

    /**
     * Automatically hash the password when it is set.
     *
     * @param  string  $value
     */
    // public function setPasswordAttribute($value)
    // {
    //     $this->attributes['password'] = bcrypt($value);
    // }

    /**
     * "Forgot password" email with a link to the website's reset page.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    protected static $recordEvents = ['created', 'updated', 'deleted'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()                   // Log all attributes
            ->logExcept(['password', 'remember_token', 'telegram_chat_id']) // never keep secrets in the log
            ->useLogName('users')  // Optional log name
            ->dontSubmitEmptyLogs();     // Avoid empty logs
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        // ✅ Get the user's Khmer name or fallback to 'System'
        $userName = auth()->user()?->name_kh ?? 'System';

        // ✅ Translate the action
        $action = match ($eventName) {
            'created' => 'បង្កើត',
            'updated' => 'កែប្រែ',
            'deleted' => 'លុប',
            default => 'ធ្វើប្រតិបត្តិការលើ',
        };

        // ✅ Build the activity description
        $activity->description = "{$userName} បាន{$action} អ្នកប្រើប្រាស់ {$this->name_kh} {$this->code}";
    }

    protected function branchColumn(): string
    {
        return 'users.branch_id';
    }

    #[Scope]
    public function filter($query, array $filters)
    {
        $query->when(! empty($filters['search']), function ($query) use ($filters) {
            return $query->where(function ($q) use ($filters) {
                $searchTerm = '%'.trim($filters['search']).'%';
                // Phone numbers are typed with or without spaces
                $digits = preg_replace('/\D/', '', $filters['search']);

                $q->where('name_kh', 'like', $searchTerm)
                    ->orWhere('code', 'like', $searchTerm)
                    ->orWhere('name_en', 'like', $searchTerm)
                    ->orWhere('username', 'like', $searchTerm)
                    ->orWhere('email', 'like', $searchTerm)
                    ->orWhere('national_id_number', 'like', $searchTerm);

                if (strlen($digits) >= 3) {
                    $q->orWhereRaw("REPLACE(contact, ' ', '') LIKE ?", ["%{$digits}%"]);
                }

                return $q;
            });
        });

        // Active / disabled account
        $query->when(isset($filters['is_active']) && $filters['is_active'] !== '', function ($query) use ($filters) {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        });

        $query->when(! empty($filters['role_id']), fn ($q) => $q->where('role_id', $filters['role_id']));
        $query->when(! empty($filters['gender']), fn ($q) => $q->where('gender', $filters['gender']));

        // Join date range
        $query->when(! empty($filters['join_from']), fn ($q) => $q->whereDate('join_date', '>=', $filters['join_from']));
        $query->when(! empty($filters['join_to']), fn ($q) => $q->whereDate('join_date', '<=', $filters['join_to']));

        // Last login: today | 7 | 30 (days) | inactive_30 (not in 30 days) | never
        $query->when(! empty($filters['last_login']), function ($query) use ($filters) {
            match ((string) $filters['last_login']) {
                'today' => $query->whereDate('last_login', today()),
                '7', '30' => $query->where('last_login', '>=', now()->subDays((int) $filters['last_login'])),
                'inactive_30' => $query->where('last_login', '<', now()->subDays(30)),
                'never' => $query->whereNull('last_login'),
                default => null,
            };
        });
    }

    public function findForPassport(string $username)
    {
        return $this->where('username', $username)->orWhere('email', $username)->first();
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function village()
    {
        return $this->belongsTo(Village::class);
    }

    public function userPermission()
    {
        return $this->hasMany(PermissionUser::class);
    }

    public function userBranch()
    {
        return $this->hasMany(UserBranch::class, 'id', 'user_id');
    }

    public function mainUser()
    {
        return $this->belongsTo(User::class, 'parent_user_id')
            ->where('is_active', true)
            ->orderByDesc('created_at');
    }

    public function subUsers()
    {
        return $this->hasMany(User::class, 'parent_user_id')
            ->where('id', '!=', auth()->id())
            ->where('is_active', true)
            ->orderByDesc('created_at');
    }

    public function siblings()
    {
        return $this->hasMany(User::class, 'parent_user_id', 'parent_user_id')
            ->where('id', '!=', auth()->id())
            ->where('is_active', true)
            ->orderByDesc('created_at');
    }

    // ---- Learning ----

    public function quizAttempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /** Level certificates the student earned (one per level). */
    public function certificates()
    {
        return $this->hasMany(\App\Models\Learning\Certificate::class);
    }

    /** Placement tests the student took (newest = latest()). */
    public function placementResults()
    {
        return $this->hasMany(\App\Models\Learning\PlacementResult::class);
    }

    /** The level a student chose (their lessons follow it). */
    public function level()
    {
        return $this->belongsTo(\App\Models\Learning\Level::class);
    }

    public function lessonProgress()
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function writingSubmissions()
    {
        return $this->hasMany(WritingSubmission::class);
    }

    /** Quiz questions the student got wrong ("Practice my mistakes"). */
    public function mistakes()
    {
        return $this->hasMany(\App\Models\Learning\StudentMistake::class);
    }

    /** Lesson words the student saved with ⭐ ("My words"). */
    public function savedWords()
    {
        return $this->hasMany(\App\Models\Learning\SavedWord::class);
    }

    /** Every "I knew it" / "I forgot" in the daily word review. */
    public function wordReviews()
    {
        return $this->hasMany(\App\Models\Learning\WordReview::class);
    }

    /** Finished "Practice my mistakes" rounds. */
    public function mistakePractices()
    {
        return $this->hasMany(\App\Models\Learning\MistakePractice::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }
}
