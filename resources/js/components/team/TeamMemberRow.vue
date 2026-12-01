<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ChevronDown, Trash2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import TeamMemberController from '@/actions/App/Http/Controllers/TeamMemberController';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { roleLabels } from '@/lib/organisation';
import type { OrganisationRole, TeamMember } from '@/types';

const props = defineProps<{
    member: TeamMember;
}>();

const roleForm = useForm<{ role: OrganisationRole }>({
    role: props.member.role,
});
const managerForm = useForm<{ manager_user_id: number | null }>({
    manager_user_id: props.member.manager?.id ?? null,
});
const removeForm = useForm<{ member?: string }>({});
const removeDialogOpen = ref(false);

watch(
    () => props.member.role,
    (role) => {
        roleForm.role = role;
        roleForm.clearErrors();
    },
);

watch(
    () => props.member.manager?.id ?? null,
    (managerId) => {
        managerForm.manager_user_id = managerId;
        managerForm.clearErrors();
    },
);

function changeRole(event: Event): void {
    const role = (event.target as HTMLSelectElement).value as OrganisationRole;

    roleForm.role = role;
    roleForm.patch(TeamMemberController.updateRole.url(props.member.id), {
        preserveScroll: true,
        onError: () => {
            roleForm.role = props.member.role;
        },
    });
}

function changeManager(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;

    managerForm.manager_user_id = value === '' ? null : Number(value);
    managerForm.patch(TeamMemberController.updateManager.url(props.member.id), {
        preserveScroll: true,
        onError: () => {
            managerForm.manager_user_id = props.member.manager?.id ?? null;
        },
    });
}

function removeMember(): void {
    removeForm.delete(TeamMemberController.destroy.url(props.member.id), {
        preserveScroll: true,
        onSuccess: () => {
            removeDialogOpen.value = false;
        },
    });
}
</script>

<template>
    <tr class="border-b border-border last:border-0">
        <td class="px-4 py-3">
            <div class="flex min-w-0 flex-col">
                <span class="flex items-center gap-2">
                    <span class="truncate font-medium">{{ member.name }}</span>
                    <Badge v-if="member.is_current_user" variant="secondary"
                        >You</Badge
                    >
                </span>
                <span class="truncate text-sm text-muted-foreground">
                    {{ member.email }}
                </span>
            </div>
        </td>

        <td class="px-4 py-3">
            <template v-if="member.can.update_role">
                <label class="sr-only" :for="`role-${member.id}`">
                    Role for {{ member.name }}
                </label>
                <div class="relative">
                    <select
                        :id="`role-${member.id}`"
                        class="h-9 w-full min-w-32 appearance-none rounded-md border border-input bg-transparent py-1 pr-8 pl-3 text-sm shadow-sm transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
                        :value="roleForm.role"
                        :disabled="roleForm.processing"
                        :data-test="`role-select-${member.id}`"
                        @change="changeRole"
                    >
                        <option
                            v-for="(label, value) in roleLabels"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </option>
                    </select>
                    <ChevronDown
                        class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                </div>
                <InputError class="mt-1" :message="roleForm.errors.role" />
            </template>
            <Badge v-else variant="outline">{{
                roleLabels[member.role]
            }}</Badge>
        </td>

        <td class="px-4 py-3">
            <template
                v-if="
                    member.manager_options.length > 0 ||
                    member.can_unassign_manager
                "
            >
                <label class="sr-only" :for="`manager-${member.id}`">
                    Team lead for {{ member.name }}
                </label>
                <div class="relative">
                    <select
                        :id="`manager-${member.id}`"
                        class="h-9 w-full min-w-36 appearance-none rounded-md border border-input bg-transparent py-1 pr-8 pl-3 text-sm shadow-sm transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
                        :value="managerForm.manager_user_id ?? ''"
                        :disabled="managerForm.processing"
                        :data-test="`manager-select-${member.id}`"
                        @change="changeManager"
                    >
                        <option v-if="member.can_unassign_manager" value="">
                            Unassigned
                        </option>
                        <option
                            v-for="manager in member.manager_options"
                            :key="manager.id"
                            :value="manager.id"
                        >
                            {{ manager.name }}
                        </option>
                    </select>
                    <ChevronDown
                        class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                </div>
                <InputError
                    class="mt-1"
                    :message="managerForm.errors.manager_user_id"
                />
            </template>
            <span v-else class="text-sm text-muted-foreground">
                {{ member.manager?.name ?? 'Unassigned' }}
            </span>
        </td>

        <td class="px-4 py-3 text-sm text-muted-foreground">
            {{ member.joined_at ?? '—' }}
        </td>

        <td class="px-4 py-3 text-right">
            <Dialog v-if="member.can.remove" v-model:open="removeDialogOpen">
                <DialogTrigger as-child>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="text-destructive hover:text-destructive"
                        :data-test="`remove-member-${member.id}`"
                    >
                        <Trash2 />
                        Remove
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogHeader class="space-y-3">
                        <DialogTitle>Remove {{ member.name }}?</DialogTitle>
                        <DialogDescription>
                            They will lose access to this organisation's data.
                            Their account and historical records are kept, and
                            any employees they lead will become unassigned.
                        </DialogDescription>
                    </DialogHeader>

                    <InputError :message="removeForm.errors.member" />

                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button variant="secondary">Cancel</Button>
                        </DialogClose>
                        <Button
                            variant="destructive"
                            :disabled="removeForm.processing"
                            :data-test="`confirm-remove-member-${member.id}`"
                            @click="removeMember"
                        >
                            Remove member
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </td>
    </tr>
</template>
