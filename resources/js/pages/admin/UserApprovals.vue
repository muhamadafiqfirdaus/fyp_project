<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type UserApproval = {
    id: number;
    name: string;
    email: string;
    role: 'student' | 'alumni' | 'employer' | 'admin';
    status: 'pending' | 'active' | 'suspended';
    created_at: string | null;
    first_name: string | null;
    last_name: string | null;
    graduation_year: number | null;
    national_id: string | null;
    passport_number: string | null;
    company_name: string | null;
    support_document_path: string | null;
    support_document_url: string | null;
    update_url: string;
};

type Props = {
    users: UserApproval[];
};

defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'User approvals',
                href: '/admin/user-approvals',
            },
        ],
    },
});

const badgeVariantByStatus = {
    pending: 'secondary',
    active: 'default',
    suspended: 'destructive',
} as const;

const selectedUser = ref<UserApproval | null>(null);
const isReviewOpen = ref(false);

const openReview = (user: UserApproval) => {
    selectedUser.value = user;
    isReviewOpen.value = true;
};
</script>

<template>
    <Head title="User approvals" />

    <div class="space-y-6 p-4">
        <Heading
            title="User approvals"
            description="Approve, suspend, or keep accounts pending."
        />

        <div class="overflow-hidden rounded-lg border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th class="px-4 py-3 font-medium">User</th>
                        <th class="px-4 py-3 font-medium">Role</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Registered</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in users"
                        :key="user.id"
                        class="interactive-row border-t align-top"
                    >
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ user.name }}</p>
                            <p class="text-muted-foreground">
                                {{ user.email }}
                            </p>
                        </td>
                        <td class="px-4 py-3 capitalize">{{ user.role }}</td>
                        <td class="px-4 py-3">
                            <Badge :variant="badgeVariantByStatus[user.status]">
                                {{ user.status }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ user.created_at ?? '-' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-start gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    @click="openReview(user)"
                                >
                                    Review
                                </Button>

                                <Form
                                    :action="user.update_url"
                                    method="post"
                                    v-slot="{ processing, errors }"
                                >
                                    <input
                                        type="hidden"
                                        name="_method"
                                        value="PATCH"
                                    />
                                    <input
                                        type="hidden"
                                        name="status"
                                        value="active"
                                    />
                                    <Button
                                        type="submit"
                                        size="sm"
                                        :disabled="
                                            processing ||
                                            user.status === 'active'
                                        "
                                    >
                                        Approve
                                    </Button>
                                    <InputError
                                        :message="errors.status"
                                        class="mt-1"
                                    />
                                </Form>

                                <Form
                                    :action="user.update_url"
                                    method="post"
                                    v-slot="{ processing, errors }"
                                >
                                    <input
                                        type="hidden"
                                        name="_method"
                                        value="PATCH"
                                    />
                                    <input
                                        type="hidden"
                                        name="status"
                                        value="suspended"
                                    />
                                    <Button
                                        type="submit"
                                        size="sm"
                                        variant="destructive"
                                        :disabled="
                                            processing ||
                                            user.status === 'suspended'
                                        "
                                    >
                                        Suspend
                                    </Button>
                                    <InputError
                                        :message="errors.status"
                                        class="mt-1"
                                    />
                                </Form>

                                <Form
                                    :action="user.update_url"
                                    method="post"
                                    v-slot="{ processing, errors }"
                                >
                                    <input
                                        type="hidden"
                                        name="_method"
                                        value="PATCH"
                                    />
                                    <input
                                        type="hidden"
                                        name="status"
                                        value="pending"
                                    />
                                    <Button
                                        type="submit"
                                        size="sm"
                                        variant="secondary"
                                        :disabled="
                                            processing ||
                                            user.status === 'pending'
                                        "
                                    >
                                        Set pending
                                    </Button>
                                    <InputError
                                        :message="errors.status"
                                        class="mt-1"
                                    />
                                </Form>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="users.length === 0" class="border-t">
                        <td
                            colspan="5"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No users available for moderation.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Dialog :open="isReviewOpen" @update:open="isReviewOpen = $event">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>User information</DialogTitle>
                    <DialogDescription>
                        Review user details before approving or suspending.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="selectedUser" class="grid gap-3 text-sm">
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground">Name</span>
                        <span>{{ selectedUser.name }}</span>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground">Email</span>
                        <span>{{ selectedUser.email }}</span>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground">First name</span>
                        <span>{{ selectedUser.first_name ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground">Last name</span>
                        <span>{{ selectedUser.last_name ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground">Role</span>
                        <span class="capitalize">{{ selectedUser.role }}</span>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground">Status</span>
                        <span class="capitalize">{{
                            selectedUser.status
                        }}</span>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground"
                            >Graduation year</span
                        >
                        <span>{{ selectedUser.graduation_year ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground">National ID</span>
                        <span>{{ selectedUser.national_id ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground"
                            >Passport number</span
                        >
                        <span>{{ selectedUser.passport_number ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground">Company</span>
                        <span>{{ selectedUser.company_name ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground"
                            >Support document</span
                        >
                        <span>
                            <a
                                v-if="selectedUser.support_document_url"
                                :href="selectedUser.support_document_url"
                                target="_blank"
                                class="text-primary underline underline-offset-4"
                            >
                                View document
                            </a>
                            <span v-else>-</span>
                        </span>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] gap-2">
                        <span class="text-muted-foreground">Registered</span>
                        <span>{{ selectedUser.created_at ?? '-' }}</span>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
