<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Check, Circle, Plus, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types/auth';

type RoleProfile = {
    student_id?: string | null;
    student_faculty?: string | null;
    student_program?: string | null;
    student_bio?: string | null;
    student_linkedin_url?: string | null;
    alumni_current_company?: string | null;
    alumni_job_title?: string | null;
    alumni_faculty?: string | null;
    alumni_grad_year?: number | string | null;
    alumni_industry?: string | null;
    alumni_location?: string | null;
    alumni_bio?: string | null;
    alumni_linkedin_url?: string | null;
    alumni_open_to_mentorship?: boolean;
    alumni_skills?: string[];
    employer_website?: string | null;
    employer_industry?: string | null;
    employer_company_size?: string | null;
    employer_company_description?: string | null;
};

type Props = {
    companyLogoUrl?: string | null;
    profilePhotoUrl?: string | null;
    employerVerificationDocumentName?: string | null;
    roleProfile: RoleProfile;
    profileCompletion: {
        required: number;
        filled: number;
        percentage: number;
        complete: boolean;
        items: {
            key: string;
            label: string;
            complete: boolean;
        }[];
    };
};

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profile settings',
                href: edit(),
            },
        ],
    },
});

const page = usePage<{ auth: Auth }>();
const user = computed(() => page.props.auth.user);
const completionLabel = computed(() =>
    props.profileCompletion.complete ? 'Complete' : 'Incomplete',
);
const alumniSkills = ref<string[]>([
    ...(props.roleProfile.alumni_skills ?? []),
]);
const alumniSkillInput = ref('');
const canAddAlumniSkill = computed(() => alumniSkills.value.length < 10);

const addAlumniSkill = () => {
    if (!canAddAlumniSkill.value) {
        return;
    }

    const skill = alumniSkillInput.value.trim();

    if (skill === '') {
        return;
    }

    const alreadyExists = alumniSkills.value.some(
        (item) => item.toLowerCase() === skill.toLowerCase(),
    );

    if (!alreadyExists) {
        alumniSkills.value.push(skill);
    }

    alumniSkillInput.value = '';
};

const removeAlumniSkill = (skill: string) => {
    alumniSkills.value = alumniSkills.value.filter((item) => item !== skill);
};
</script>

<template>
    <Head title="Profile settings" />

    <h1 class="sr-only">Profile settings</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Profile information"
            description="Update your account and role-specific profile details"
        />

        <div
            class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start"
        >
            <Form
                v-bind="ProfileController.update.form()"
                class="space-y-6"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <div
                    class="flex flex-col gap-4 rounded-lg border bg-card p-4 sm:flex-row sm:items-center"
                >
                    <div
                        class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted text-2xl font-semibold text-muted-foreground"
                    >
                        <img
                            v-if="profilePhotoUrl"
                            :src="profilePhotoUrl"
                            alt="Profile photo"
                            class="h-full w-full object-cover"
                        />
                        <span v-else>
                            {{
                                `${user.first_name?.[0] ?? ''}${user.last_name?.[0] ?? ''}` ||
                                user.name?.[0] ||
                                'U'
                            }}
                        </span>
                    </div>

                    <div class="grid flex-1 gap-3">
                        <div>
                            <Label for="profile_photo">Profile photo</Label>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Upload a clear photo for your profile and
                                directory presence.
                            </p>
                        </div>
                        <Input
                            id="profile_photo"
                            type="file"
                            name="profile_photo"
                            accept="image/png,image/jpeg,image/webp"
                        />
                        <InputError
                            class="mt-2"
                            :message="errors.profile_photo"
                        />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="first_name">First name</Label>
                        <Input
                            id="first_name"
                            class="mt-1 block w-full"
                            name="first_name"
                            :default-value="user.first_name ?? ''"
                            required
                            autocomplete="given-name"
                            placeholder="First name"
                        />
                        <InputError class="mt-2" :message="errors.first_name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="last_name">Last name</Label>
                        <Input
                            id="last_name"
                            class="mt-1 block w-full"
                            name="last_name"
                            :default-value="user.last_name ?? ''"
                            required
                            autocomplete="family-name"
                            placeholder="Last name"
                        />
                        <InputError class="mt-2" :message="errors.last_name" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
                    <Input
                        id="email"
                        type="email"
                        class="mt-1 block w-full"
                        name="email"
                        :default-value="user.email"
                        required
                        autocomplete="username"
                        placeholder="Email address"
                    />
                    <InputError class="mt-2" :message="errors.email" />
                </div>

                <div v-if="user.role === 'student'" class="space-y-4">
                    <h3 class="text-sm font-medium">Student profile</h3>

                    <div class="grid gap-2">
                        <Label for="student_id">Student ID</Label>
                        <Input
                            id="student_id"
                            name="student_id"
                            :default-value="roleProfile.student_id ?? ''"
                            placeholder="e.g. 123456"
                        />
                        <InputError class="mt-2" :message="errors.student_id" />
                    </div>

                    <div class="grid gap-2 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="student_faculty">Faculty</Label>
                            <Input
                                id="student_faculty"
                                name="student_faculty"
                                :default-value="
                                    roleProfile.student_faculty ?? ''
                                "
                                placeholder="Faculty"
                            />
                            <InputError
                                class="mt-2"
                                :message="errors.student_faculty"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="student_program">Program</Label>
                            <Input
                                id="student_program"
                                name="student_program"
                                :default-value="
                                    roleProfile.student_program ?? ''
                                "
                                placeholder="Program"
                            />
                            <InputError
                                class="mt-2"
                                :message="errors.student_program"
                            />
                        </div>
                    </div>
                </div>

                <div v-if="user.role === 'alumni'" class="space-y-4">
                    <h3 class="text-sm font-medium">Alumni profile</h3>

                    <div class="grid gap-2 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="graduation_year">Graduation year</Label>
                            <Input
                                id="graduation_year"
                                type="number"
                                name="graduation_year"
                                :default-value="
                                    user.graduation_year ??
                                    roleProfile.alumni_grad_year ??
                                    ''
                                "
                                placeholder="e.g. 2024"
                            />
                            <InputError
                                class="mt-2"
                                :message="errors.graduation_year"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label for="alumni_job_title">Job title</Label>
                            <Input
                                id="alumni_job_title"
                                name="alumni_job_title"
                                :default-value="
                                    roleProfile.alumni_job_title ?? ''
                                "
                                placeholder="Job title"
                            />
                            <InputError
                                class="mt-2"
                                :message="errors.alumni_job_title"
                            />
                        </div>
                    </div>

                    <div class="grid gap-2 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="alumni_faculty">Faculty</Label>
                            <Input
                                id="alumni_faculty"
                                name="alumni_faculty"
                                :default-value="
                                    roleProfile.alumni_faculty ?? ''
                                "
                                placeholder="Faculty"
                            />
                            <InputError
                                class="mt-2"
                                :message="errors.alumni_faculty"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="alumni_current_company"
                                >Current company</Label
                            >
                            <Input
                                id="alumni_current_company"
                                name="alumni_current_company"
                                :default-value="
                                    roleProfile.alumni_current_company ?? ''
                                "
                                placeholder="Company"
                            />
                            <InputError
                                class="mt-2"
                                :message="errors.alumni_current_company"
                            />
                        </div>
                    </div>

                    <div class="grid gap-2 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="alumni_industry">Industry</Label>
                            <Input
                                id="alumni_industry"
                                name="alumni_industry"
                                :default-value="
                                    roleProfile.alumni_industry ?? ''
                                "
                                placeholder="Industry"
                            />
                            <InputError
                                class="mt-2"
                                :message="errors.alumni_industry"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="alumni_location">Location</Label>
                            <Input
                                id="alumni_location"
                                name="alumni_location"
                                :default-value="
                                    roleProfile.alumni_location ?? ''
                                "
                                placeholder="Location"
                            />
                            <InputError
                                class="mt-2"
                                :message="errors.alumni_location"
                            />
                        </div>
                    </div>

                    <div class="grid gap-2 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="alumni_linkedin_url"
                                >LinkedIn URL</Label
                            >
                            <Input
                                id="alumni_linkedin_url"
                                name="alumni_linkedin_url"
                                :default-value="
                                    roleProfile.alumni_linkedin_url ?? ''
                                "
                                placeholder="https://linkedin.com/in/..."
                            />
                            <InputError
                                class="mt-2"
                                :message="errors.alumni_linkedin_url"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="alumni_open_to_mentorship"
                                >Mentorship availability</Label
                            >
                            <select
                                id="alumni_open_to_mentorship"
                                name="alumni_open_to_mentorship"
                                class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                :value="
                                    roleProfile.alumni_open_to_mentorship
                                        ? '1'
                                        : '0'
                                "
                            >
                                <option value="0">Not available</option>
                                <option value="1">Open to mentorship</option>
                            </select>
                            <InputError
                                class="mt-2"
                                :message="errors.alumni_open_to_mentorship"
                            />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="alumni_bio">Bio</Label>
                        <textarea
                            id="alumni_bio"
                            name="alumni_bio"
                            :value="roleProfile.alumni_bio ?? ''"
                            class="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm"
                            placeholder="Share your experience and interests"
                        />
                        <InputError class="mt-2" :message="errors.alumni_bio" />
                    </div>

                    <div class="grid gap-3">
                        <div>
                            <Label for="alumni_skill_input">Skills</Label>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Add up to 10 short skills shown in the alumni
                                directory.
                            </p>
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row">
                            <Input
                                id="alumni_skill_input"
                                v-model="alumniSkillInput"
                                maxlength="50"
                                placeholder="e.g. Data Analysis"
                                :disabled="!canAddAlumniSkill"
                                @keydown.enter.prevent="addAlumniSkill"
                            />
                            <Button
                                type="button"
                                class="shrink-0 gap-2"
                                :disabled="!canAddAlumniSkill"
                                @click="addAlumniSkill"
                            >
                                <Plus class="size-4" />
                                Add skill
                            </Button>
                        </div>

                        <div
                            v-if="alumniSkills.length"
                            class="flex flex-wrap gap-2"
                        >
                            <span
                                v-for="skill in alumniSkills"
                                :key="skill"
                                class="inline-flex items-center gap-1.5 rounded-md border border-border bg-secondary px-2.5 py-1 text-sm font-medium"
                            >
                                {{ skill }}
                                <button
                                    type="button"
                                    class="text-muted-foreground hover:text-foreground"
                                    :aria-label="`Remove ${skill}`"
                                    @click="removeAlumniSkill(skill)"
                                >
                                    <X class="size-3.5" />
                                </button>
                                <input
                                    type="hidden"
                                    name="alumni_skills[]"
                                    :value="skill"
                                />
                            </span>
                        </div>
                        <input
                            v-else
                            type="hidden"
                            name="alumni_skills[]"
                            value=""
                        />
                        <p class="text-xs text-muted-foreground">
                            {{ alumniSkills.length }} of 10 skills added.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="
                                errors.alumni_skills ||
                                errors['alumni_skills.0']
                            "
                        />
                    </div>
                </div>

                <div v-if="user.role === 'employer'" class="space-y-4">
                    <h3 class="text-sm font-medium">Employer profile</h3>

                    <div class="grid gap-2">
                        <Label for="company_name">Company name</Label>
                        <Input
                            id="company_name"
                            name="company_name"
                            :default-value="user.company_name ?? ''"
                            placeholder="Company name"
                        />
                        <InputError
                            class="mt-2"
                            :message="errors.company_name"
                        />
                    </div>

                    <div class="grid gap-2 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="employer_website"
                                >Company website</Label
                            >
                            <Input
                                id="employer_website"
                                name="employer_website"
                                :default-value="
                                    roleProfile.employer_website ?? ''
                                "
                                placeholder="https://example.com"
                            />
                            <InputError
                                class="mt-2"
                                :message="errors.employer_website"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="employer_industry">Industry</Label>
                            <Input
                                id="employer_industry"
                                name="employer_industry"
                                :default-value="
                                    roleProfile.employer_industry ?? ''
                                "
                                placeholder="Industry"
                            />
                            <InputError
                                class="mt-2"
                                :message="errors.employer_industry"
                            />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="employer_company_size">Company size</Label>
                        <Input
                            id="employer_company_size"
                            name="employer_company_size"
                            :default-value="
                                roleProfile.employer_company_size ?? ''
                            "
                            placeholder="e.g. 51-200 employees"
                        />
                        <InputError
                            class="mt-2"
                            :message="errors.employer_company_size"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="employer_company_description"
                            >Company description</Label
                        >
                        <textarea
                            id="employer_company_description"
                            name="employer_company_description"
                            :default-value="
                                roleProfile.employer_company_description ?? ''
                            "
                            rows="5"
                            class="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            placeholder="Briefly describe your company, culture, products, or hiring focus."
                        />
                        <p class="text-xs text-muted-foreground">
                            This appears on job details so candidates understand
                            your organization.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="errors.employer_company_description"
                        />
                    </div>

                    <div class="grid gap-3">
                        <Label for="company_logo">Company logo</Label>
                        <div
                            v-if="companyLogoUrl"
                            class="h-20 w-20 overflow-hidden rounded-md border bg-background"
                        >
                            <img
                                :src="companyLogoUrl"
                                alt="Company logo"
                                class="h-full w-full object-cover"
                            />
                        </div>
                        <Input
                            id="company_logo"
                            type="file"
                            name="company_logo"
                            accept="image/png,image/jpeg,image/webp"
                        />
                        <InputError
                            class="mt-2"
                            :message="errors.company_logo"
                        />
                    </div>

                    <div class="grid gap-3">
                        <Label for="employer_verification_document"
                            >Verification document</Label
                        >
                        <p
                            v-if="employerVerificationDocumentName"
                            class="text-xs text-muted-foreground"
                        >
                            Current file: {{ employerVerificationDocumentName }}
                        </p>
                        <Input
                            id="employer_verification_document"
                            type="file"
                            name="employer_verification_document"
                            accept=".pdf,image/png,image/jpeg"
                        />
                        <InputError
                            class="mt-2"
                            :message="errors.employer_verification_document"
                        />
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <Button
                        :disabled="processing"
                        data-test="update-profile-button"
                        >Save</Button
                    >

                    <Transition
                        enter-active-class="transition ease-in-out"
                        enter-from-class="opacity-0"
                        leave-active-class="transition ease-in-out"
                        leave-to-class="opacity-0"
                    >
                        <p
                            v-show="recentlySuccessful"
                            class="text-sm text-muted-foreground"
                        >
                            Saved.
                        </p>
                    </Transition>
                </div>
            </Form>

            <aside class="rounded-lg border bg-card p-5 lg:sticky lg:top-24">
                <div class="flex items-start justify-between gap-4">
                    <div class="space-y-1">
                        <p class="text-base font-semibold">Profile readiness</p>
                        <p class="text-sm text-muted-foreground">
                            {{ profileCompletion.filled }} of
                            {{ profileCompletion.required }} required fields
                            completed.
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-3xl font-semibold">
                            {{ profileCompletion.percentage }}%
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ completionLabel }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 h-2 rounded-full bg-muted">
                    <div
                        class="h-2 rounded-full bg-primary"
                        :style="{ width: `${profileCompletion.percentage}%` }"
                    />
                </div>

                <div class="mt-5 grid gap-2">
                    <div
                        v-for="item in profileCompletion.items"
                        :key="item.key"
                        class="flex items-center gap-2 rounded-md border border-border bg-background px-3 py-2 text-sm"
                        :class="
                            item.complete
                                ? 'text-foreground'
                                : 'text-muted-foreground'
                        "
                    >
                        <span
                            class="flex size-5 shrink-0 items-center justify-center rounded-full"
                            :class="
                                item.complete
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground'
                            "
                        >
                            <Check v-if="item.complete" class="size-3.5" />
                            <Circle v-else class="size-3.5" />
                        </span>
                        <span class="min-w-0 truncate">{{ item.label }}</span>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <DeleteUser />
</template>
