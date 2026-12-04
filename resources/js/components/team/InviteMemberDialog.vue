<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ChevronDown, UserPlus } from '@lucide/vue';
import { ref, watch } from 'vue';
import TeamInvitationController from '@/actions/App/Http/Controllers/TeamInvitationController';
import InputError from '@/components/InputError.vue';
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
import { Input } from '@/components/ui/input';
import { roleLabels } from '@/lib/organisation';
import type { OrganisationRole } from '@/types';

defineProps<{
    expiryDays: number;
}>();

const open = ref(false);

const form = useForm<{ email: string; role: OrganisationRole }>({
    email: '',
    role: 'employee',
});

watch(open, (isOpen) => {
    if (!isOpen) {
        form.clearErrors();
    }
});

function invite(): void {
    form.post(TeamInvitationController.store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            open.value = false;
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button data-test="invite-member">
                <UserPlus />
                Invite member
            </Button>
        </DialogTrigger>

        <DialogContent>
            <form class="space-y-4" @submit.prevent="invite">
                <DialogHeader class="space-y-3">
                    <DialogTitle>Invite a team member</DialogTitle>
                    <DialogDescription>
                        We will email them a link to join this organisation.
                        Invitations expire after {{ expiryDays }} days.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-2">
                    <label
                        for="invite-email"
                        class="text-sm leading-none font-medium"
                    >
                        Email address
                    </label>
                    <Input
                        id="invite-email"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        placeholder="name@example.com"
                        data-test="invite-email"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="space-y-2">
                    <label
                        for="invite-role"
                        class="text-sm leading-none font-medium"
                    >
                        Role
                    </label>
                    <div class="relative">
                        <select
                            id="invite-role"
                            v-model="form.role"
                            class="h-9 w-full appearance-none rounded-md border border-input bg-transparent py-1 pr-8 pl-3 text-sm shadow-sm transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="form.processing"
                            data-test="invite-role"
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
                    <InputError :message="form.errors.role" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button
                            type="button"
                            variant="secondary"
                            :disabled="form.processing"
                        >
                            Cancel
                        </Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        data-test="send-invitation"
                    >
                        Send invitation
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
