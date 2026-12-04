<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { RotateCw, Trash2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import TeamInvitationController from '@/actions/App/Http/Controllers/TeamInvitationController';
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
import type { TeamInvitation } from '@/types';

const props = defineProps<{
    invitation: TeamInvitation;
}>();

const resendForm = useForm<{ invitation?: string }>({});
const revokeForm = useForm<{ invitation?: string }>({});
const revokeDialogOpen = ref(false);

watch(revokeDialogOpen, (isOpen) => {
    if (!isOpen) {
        revokeForm.clearErrors();
    }
});

function resend(): void {
    resendForm.post(TeamInvitationController.resend.url(props.invitation.id), {
        preserveScroll: true,
    });
}

function revoke(): void {
    revokeForm.delete(
        TeamInvitationController.destroy.url(props.invitation.id),
        {
            preserveScroll: true,
            onSuccess: () => {
                revokeDialogOpen.value = false;
            },
        },
    );
}
</script>

<template>
    <tr class="border-b border-border last:border-0">
        <td class="px-4 py-3">
            <span class="truncate font-medium">{{ invitation.email }}</span>
        </td>

        <td class="px-4 py-3">
            <Badge variant="outline">{{ roleLabels[invitation.role] }}</Badge>
        </td>

        <td class="px-4 py-3 text-sm text-muted-foreground">
            {{ invitation.invited_by ?? '—' }}
        </td>

        <td class="px-4 py-3 text-sm">
            <span :class="invitation.is_expired ? 'text-destructive' : ''">
                {{ invitation.is_expired ? 'Expired' : invitation.expires_at }}
            </span>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex items-center justify-end gap-1">
                <Button
                    variant="ghost"
                    size="sm"
                    :disabled="resendForm.processing"
                    :data-test="`resend-invitation-${invitation.id}`"
                    @click="resend"
                >
                    <RotateCw />
                    Resend
                </Button>

                <Dialog v-model:open="revokeDialogOpen">
                    <DialogTrigger as-child>
                        <Button
                            variant="ghost"
                            size="sm"
                            class="text-destructive hover:text-destructive"
                            :data-test="`revoke-invitation-${invitation.id}`"
                        >
                            <Trash2 />
                            Revoke
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader class="space-y-3">
                            <DialogTitle>
                                Revoke the invitation for
                                {{ invitation.email }}?
                            </DialogTitle>
                            <DialogDescription>
                                The link in their invitation email will stop
                                working. You can invite them again later.
                            </DialogDescription>
                        </DialogHeader>

                        <InputError :message="revokeForm.errors.invitation" />

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button variant="secondary">Cancel</Button>
                            </DialogClose>
                            <Button
                                variant="destructive"
                                :disabled="revokeForm.processing"
                                :data-test="`confirm-revoke-invitation-${invitation.id}`"
                                @click="revoke"
                            >
                                Revoke invitation
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>

            <InputError class="mt-1" :message="resendForm.errors.invitation" />
        </td>
    </tr>
</template>
