<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
  protected $fillable = [
        'name',
        'email',
        'password',
        'profile_img',

        'empid',
        'mobile',
        'dob',

        'company_id',
        'branch_id',
        'team_id',

        'address',

        'status',
   'salary',
        'start_time',
        'end_time',

        'role_id',
        'position',

        // ✅ NEW
        'designation',          // TL / TM
        'qualification',
        'joining_date',
        'experience',

        // ✅ Employee status ENUM
        'employee_status',      // working / notice_period / relieved
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

       protected $attributes = array(
        'FullImgPath' => ''
    );
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    
    public function leaves()
   {
    return $this->hasMany(Useractivity::class)->where('status', 'approved')->whereIn('activity_type', ['cl','leave']);
  }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branches()
    {
        return $this->belongsToMany(Branch::class, 'user_branch');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
    
    public function useractivities()
    {
        return $this->hasMany(Useractivity::class);
    }

     public function getFullImgPathAttribute()
{
    return $this->profile_img 
        ? url('public/images/profile/' . $this->profile_img)
        : null;
}
public function role()
{
    return $this->belongsTo(Role::class, 'role_id');
}

    // public function present()
    // {
    //     if($this->attendances){
    //         return $this->attendances->where('type', 'PRESENT')->count();
    //     }
    //     return 0;
    // }

    // public function halfday()
    // {
    //     if($this->attendances){
    //         return $this->attendances->where('type', 'HALFDAY')->count();
    //     }
    //     return 0;
    // }
    
    // public function absent()
    // {
    //     if($this->attendances){
    //         return $this->attendances->where('type', 'ABSENT')->count();
    //     }
    //     return 0;
    // }

    // public function timeDelay()
    // {
    //     if($this->attendances){
    //         return $this->attendances->where('type', 'ABSENT')->whereNotNull('checkout')->count();
    //     }
    //     return 0;
    // }


}
