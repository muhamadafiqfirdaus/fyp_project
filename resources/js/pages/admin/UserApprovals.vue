<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type UserApproval = {
    id: number;
    name: string;
    email: string;
    role: 'student' | 'alumni' | 'employer' | 'admin';
    status: 'pending' | 'active' | 'suspended';
    created_at: string | null;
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
                        class="border-t align-top"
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
    </div>
</template>
