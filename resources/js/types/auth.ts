export type User = {
    id: number;
    name: string;
    first_name?: string | null;
    last_name?: string | null;
    email: string;
    role: 'student' | 'alumni' | 'employer' | 'admin';
    status: 'pending' | 'active' | 'suspended';
    graduation_year?: number | null;
    company_name?: string | null;
    company_logo_path?: string | null;
    profile_completion?: {
        required: number;
        filled: number;
        percentage: number;
        complete: boolean;
        items?: {
            key: string;
            label: string;
            complete: boolean;
        }[];
    };
    student_profile?: {
        student_id?: string | null;
        faculty?: string | null;
        program?: string | null;
        bio?: string | null;
        linkedin_url?: string | null;
        profile_photo_path?: string | null;
    } | null;
    alumni_profile?: {
        current_company?: string | null;
        job_title?: string | null;
        industry?: string | null;
        skills?: string[];
        location?: string | null;
        bio?: string | null;
        linkedin_url?: string | null;
        profile_photo_path?: string | null;
    } | null;
    employer_profile?: {
        company_website?: string | null;
        industry?: string | null;
        company_size?: string | null;
        company_description?: string | null;
        profile_photo_path?: string | null;
    } | null;
    avatar?: string | null;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

export type AppNotificationData = {
    type?: string;
    title?: string;
    message?: string;
    url?: string;
    [key: string]: unknown;
};

export type AppNotification = {
    id: string;
    type: string;
    data: AppNotificationData;
    read_at: string | null;
    created_at: string | null;
};

export type NotificationsPayload = {
    unread_count: number;
    recent: AppNotification[];
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
