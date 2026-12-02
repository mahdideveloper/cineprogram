<?php

namespace App\Support;

/** Project-level access roles (spec section 8). Titles shown in the UI are separate (project_roles). */
final class ProjectAccess
{
    public const PRODUCER = 'producer';

    public const DIRECTOR = 'director';

    public const PRODUCTION_MANAGER = 'production_manager';

    public const PLANNER = 'planner';

    public const ACCOUNTANT = 'accountant';

    public const UNIT_HEAD = 'unit_head';

    public const SUBGROUP_HEAD = 'subgroup_head';

    public const MEMBER = 'member';

    public const ACTOR = 'actor';

    public const GUEST = 'guest';

    public const LABELS = [
        self::PRODUCER => 'تهیه‌کننده',
        self::DIRECTOR => 'کارگردان',
        self::PRODUCTION_MANAGER => 'مدیر تولید',
        self::PLANNER => 'برنامه‌ریز / دستیار اول',
        self::ACCOUNTANT => 'حسابداری',
        self::UNIT_HEAD => 'سرپرست یونیت',
        self::SUBGROUP_HEAD => 'سرپرست زیرگروه',
        self::MEMBER => 'عضو',
        self::ACTOR => 'بازیگر',
        self::GUEST => 'مهمان فقط‌خواندنی',
    ];

    /** Roles that see every unit. */
    public const SEE_ALL = [self::PRODUCER, self::PRODUCTION_MANAGER, self::PLANNER];

    /** Roles that see budgets and contracts. */
    public const FINANCE = [self::PRODUCER, self::PRODUCTION_MANAGER, self::ACCOUNTANT];

    /** Roles that manage members, units and settings. */
    public const MANAGE = [self::PRODUCER, self::PRODUCTION_MANAGER];

    /** Roles that set call times for everyone. */
    public const CALL_TIME_ALL = [self::PRODUCER, self::DIRECTOR, self::PRODUCTION_MANAGER, self::PLANNER];
}
