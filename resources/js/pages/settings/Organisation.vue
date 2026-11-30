<script setup lang="ts">
import { Form, Head, useForm } from '@inertiajs/vue3';
import OrganisationMemberController from '@/actions/App/Http/Controllers/Settings/OrganisationMemberController';
import SettingsOrganisationController from '@/actions/App/Http/Controllers/Settings/OrganisationController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/organisation';
import type { OrganisationMember, OrganisationRole } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Organisation settings',
                href: edit(),
            },
        ],
    },
});

type Props = {
    organisation: {
        id: number;
        name: string;
        slug: string;
    };
    members: OrganisationMember[];
    canManageMembers: boolean;
};

const props = defineProps<Props>();

const roleLabels: Record<OrganisationRole, string> = {
    owner: 'Owner',
    manager: 'Manager',
    employee: 'Employee',
};

const memberForm = useForm<{ role: OrganisationRole }>({ role: 'employee' });

function changeRole(
    member: OrganisationMember,
    newRole: OrganisationRole,
): void {
    memberForm
        .transform(() => ({ role: newRole }))
        .submit('patch', OrganisationMemberController.update.url(member.id), {
            preserveScroll: true,
            onFinish: () => memberForm.transform(() => ({ role: 'employee' })),
        });
}
</script>

<template>
    <Head title="Organisation settings" />

    <h1 class="sr-only">Organisation settings</h1>

    <div class="flex flex-col space-y-12">
        <div class="flex flex-col space-y-6">
            <Heading
                variant="small"
                title="Organisation"
                description="Update your organisation's name"
            />

            <Form
                v-bind="SettingsOrganisationController.update.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input
                        id="name"
                        class="mt-1 block w-full"
                        name="name"
                        :default-value="props.organisation.name"
                        required
                        autocomplete="organization"
                        placeholder="Organisation name"
                    />
                    <InputError class="mt-2" :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="slug">Slug</Label>
                    <Input
                        id="slug"
                        class="mt-1 block w-full"
                        name="slug"
                        :default-value="props.organisation.slug"
                        readonly
                        disabled
                        aria-describedby="slug-help"
                    />
                    <p id="slug-help" class="text-sm text-muted-foreground">
                        The slug is generated from your name and cannot be
                        changed.
                    </p>
                </div>

                <div class="flex items-center gap-4">
                    <Button
                        :disabled="processing"
                        data-test="update-organisation-button"
                        >Save</Button
                    >
                </div>
            </Form>
        </div>

        <div class="flex flex-col space-y-6">
            <Heading
                variant="small"
                title="Members"
                description="People who belong to this organisation"
            />

            <ul
                class="divide-y divide-border rounded-md border border-border"
                data-test="members-list"
            >
                <li
                    v-for="member in props.members"
                    :key="member.id"
                    class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ member.name }}</p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{ member.email }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <Badge v-if="!props.canManageMembers" variant="outline">
                            {{ roleLabels[member.role] }}
                        </Badge>

                        <label
                            v-else
                            class="sr-only"
                            :for="`role-${member.id}`"
                        >
                            Role for {{ member.name }}
                        </label>
                        <select
                            v-if="props.canManageMembers"
                            :id="`role-${member.id}`"
                            class="h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm"
                            :value="member.role"
                            :data-test="`role-select-${member.id}`"
                            @change="
                                changeRole(
                                    member,
                                    ($event.target as HTMLSelectElement)
                                        .value as OrganisationRole,
                                )
                            "
                        >
                            <option
                                v-for="(_, value) in roleLabels"
                                :key="value"
                                :value="value"
                            >
                                {{ roleLabels[value] }}
                            </option>
                        </select>
                    </div>
                </li>
            </ul>

            <InputError class="mt-2" :message="memberForm.errors.role" />
        </div>
    </div>
</template>
