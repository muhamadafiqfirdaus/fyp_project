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
    support_document_path?: string | null;
    company_logo_path?: string | null;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
