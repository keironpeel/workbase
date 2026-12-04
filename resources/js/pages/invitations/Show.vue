<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { roleLabels } from '@/lib/organisation';
import { dashboard, login, register } from '@/routes';
import type { OrganisationRole } from '@/types';

defineOptions({
    layout: {
        title: 'Organisation invitation',
        description: 'Review the invitation below to join the organisation.',
    },
});

type Invitation = {
    id: number;
    email: string;
    role: OrganisationRole;
    organisation: string;
    invited_by: string | null;
    expires_at: string;
    is_pending: boolean;
    is_accepted: boolean;
    is_declined: boolean;
    is_expired: boolean;
    can_respond: boolean;
    accept_url: string | null;
    decline_url: string | null;
};

const props = defineProps<{
    invitation: Invitation;
}>();

const acceptForm = useForm<{ invitation?: string }>({});
const declineForm = useForm<{ invitation?: string }>({});

const loginUrl = computed(() =>
    login.url({ query: { email: props.invitation.email } }),
);
const registerUrl = computed(() =>
    register.url({ query: { email: props.invitation.email } }),
);

function accept(): void {
    if (props.invitation.accept_url === null) {
        return;
    }

    acceptForm.post(props.invitation.accept_url);
}

function decline(): void {
    if (props.invitation.decline_url === null) {
        return;
    }

    declineForm.post(props.invitation.decline_url);
}
</script>

<template>
    <Head title="Invitation" />

    <div class="flex flex-col gap-6">
        <div class="rounded-md border border-border p-4 text-sm">
            <p class="font-medium">{{ invitation.organisation }}</p>
            <p class="mt-1 text-muted-foreground">
                {{
                    invitation.invited_by
                        ? `${invitation.invited_by} invited you`
                        : 'You have been invited'
                }}
                to join as {{ roleLabels[invitation.role] }}.
            </p>
            <p v-if="invitation.is_pending" class="mt-1 text-muted-foreground">
                Sent to {{ invitation.email }}. This invitation expires on
                {{ invitation.expires_at }}.
            </p>
        </div>

        <template v-if="invitation.is_pending && invitation.can_respond">
            <InputError
                :message="
                    acceptForm.errors.invitation ??
                    declineForm.errors.invitation
                "
            />

            <div class="flex flex-col gap-3">
                <Button
                    :disabled="acceptForm.processing || declineForm.processing"
                    @click="accept"
                >
                    Accept invitation
                </Button>
                <Button
                    variant="secondary"
                    :disabled="acceptForm.processing || declineForm.processing"
                    @click="decline"
                >
                    Decline
                </Button>
            </div>
        </template>

        <template v-else-if="invitation.is_pending">
            <div class="flex flex-col gap-3">
                <p class="text-sm text-muted-foreground">
                    Sign in or create an account with
                    <span class="font-medium text-foreground">{{
                        invitation.email
                    }}</span>
                    to respond to this invitation.
                </p>
                <Button as-child>
                    <Link :href="loginUrl">Sign in</Link>
                </Button>
                <Button variant="secondary" as-child>
                    <Link :href="registerUrl">Create an account</Link>
                </Button>
            </div>
        </template>

        <div v-else class="flex flex-col gap-3">
            <p class="text-sm text-muted-foreground">
                <template v-if="invitation.is_accepted">
                    {{
                        invitation.can_respond
                            ? 'You have already accepted this invitation.'
                            : 'This invitation has already been accepted.'
                    }}
                </template>
                <template v-else-if="invitation.is_declined">
                    {{
                        invitation.can_respond
                            ? 'You declined this invitation.'
                            : 'This invitation has already been declined.'
                    }}
                </template>
                <template v-else-if="invitation.is_expired">
                    This invitation has expired. Ask an owner of
                    {{ invitation.organisation }} to send you a new one.
                </template>
                <template v-else>
                    This invitation is no longer available.
                </template>
            </p>

            <Button v-if="invitation.can_respond" as-child>
                <Link :href="dashboard()">Go to dashboard</Link>
            </Button>
            <Button v-else as-child>
                <Link :href="loginUrl">Sign in</Link>
            </Button>
        </div>
    </div>
</template>
