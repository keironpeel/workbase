<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ChevronDown, Search, X } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InviteMemberDialog from '@/components/team/InviteMemberDialog.vue';
import TeamInvitationRow from '@/components/team/TeamInvitationRow.vue';
import TeamMemberRow from '@/components/team/TeamMemberRow.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as teamIndex } from '@/routes/team';
import { roleLabels } from '@/lib/organisation';
import type {
    OrganisationRole,
    Paginated,
    TeamFilters,
    TeamInvitation,
    TeamLeadOption,
    TeamMember,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Team',
                href: teamIndex(),
            },
        ],
    },
});

type Props = {
    members: Paginated<TeamMember>;
    invitations: TeamInvitation[];
    invitationExpiryDays: number;
    filters: TeamFilters;
    leadOptions: TeamLeadOption[];
};

const props = defineProps<Props>();

const page = usePage();

const search = ref(props.filters.search);
const role = ref<OrganisationRole | ''>(props.filters.role ?? '');
const manager = ref(props.filters.manager);

function applyFilters(): void {
    const query: Record<string, string> = {};

    if (search.value.trim() !== '') {
        query.search = search.value.trim();
    }

    if (role.value !== '') {
        query.role = role.value;
    }

    if (manager.value !== '') {
        query.manager = manager.value;
    }

    router.get(teamIndex.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function resetFilters(): void {
    search.value = '';
    role.value = '';
    manager.value = '';

    router.get(
        teamIndex.url(),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function changeRoleFilter(event: Event): void {
    role.value = (event.target as HTMLSelectElement).value as
        | OrganisationRole
        | '';

    applyFilters();
}
</script>

<template>
    <Head title="Team" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Team"
                description="Manage roles, team leads and organisation access."
                class="mb-0"
            />
            <InviteMemberDialog
                v-if="page.props.organisation.can.invite"
                :expiry-days="props.invitationExpiryDays"
            />
        </div>

        <section
            v-if="page.props.organisation.can.invite"
            class="flex flex-col gap-3"
            data-test="pending-invitations"
        >
            <div>
                <h2 class="text-base font-semibold">Pending invitations</h2>
                <p class="text-sm text-muted-foreground">
                    People who have been invited but have not joined yet.
                </p>
            </div>

            <div
                v-if="props.invitations.length > 0"
                class="overflow-hidden rounded-md border border-border"
            >
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[44rem] text-left text-sm">
                        <thead class="border-b border-border bg-muted/50">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-medium">
                                    Email
                                </th>
                                <th scope="col" class="px-4 py-3 font-medium">
                                    Role
                                </th>
                                <th scope="col" class="px-4 py-3 font-medium">
                                    Invited by
                                </th>
                                <th scope="col" class="px-4 py-3 font-medium">
                                    Expires
                                </th>
                                <th scope="col" class="px-4 py-3 text-right">
                                    <span class="sr-only">Actions</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <TeamInvitationRow
                                v-for="invitation in props.invitations"
                                :key="invitation.id"
                                :invitation="invitation"
                            />
                        </tbody>
                    </table>
                </div>
            </div>

            <p
                v-else
                class="rounded-md border border-dashed border-border px-4 py-6 text-center text-sm text-muted-foreground"
                data-test="pending-invitations-empty"
            >
                No pending invitations.
            </p>
        </section>

        <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
            <form class="flex-1" @submit.prevent="applyFilters">
                <label for="team-search" class="sr-only">Search members</label>
                <div class="relative">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="team-search"
                        :model-value="search"
                        class="pl-9"
                        type="search"
                        placeholder="Search by name or email"
                        data-test="team-search"
                        @update:model-value="search = String($event)"
                    />
                </div>
            </form>

            <div class="flex flex-col gap-3 sm:flex-row">
                <div>
                    <label for="team-role" class="sr-only"
                        >Filter by role</label
                    >
                    <div class="relative w-fit">
                        <select
                            id="team-role"
                            :value="role"
                            class="h-9 min-w-36 appearance-none rounded-md border border-input bg-transparent py-1 pr-8 pl-3 text-sm shadow-sm transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            data-test="team-role-filter"
                            @change="changeRoleFilter"
                        >
                            <option value="">All roles</option>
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
                </div>

                <div>
                    <label for="team-manager" class="sr-only"
                        >Filter by team lead</label
                    >
                    <div class="relative w-fit">
                        <select
                            id="team-manager"
                            v-model="manager"
                            class="h-9 min-w-40 appearance-none rounded-md border border-input bg-transparent py-1 pr-8 pl-3 text-sm shadow-sm transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            data-test="team-manager-filter"
                            @change="applyFilters"
                        >
                            <option value="">All teams</option>
                            <option value="me">My team</option>
                            <option value="unassigned">Unassigned</option>
                            <option
                                v-for="lead in props.leadOptions"
                                :key="lead.id"
                                :value="String(lead.id)"
                            >
                                {{ lead.name }}
                            </option>
                        </select>
                        <ChevronDown
                            class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                    </div>
                </div>

                <Button
                    type="button"
                    variant="ghost"
                    data-test="reset-team-filters"
                    @click="resetFilters"
                >
                    <X />
                    Reset
                </Button>
            </div>
        </div>

        <div class="overflow-hidden rounded-md border border-border">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[52rem] text-left text-sm">
                    <thead class="border-b border-border bg-muted/50">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">
                                Member
                            </th>
                            <th scope="col" class="px-4 py-3 font-medium">
                                Role
                            </th>
                            <th scope="col" class="px-4 py-3 font-medium">
                                Team lead
                            </th>
                            <th scope="col" class="px-4 py-3 font-medium">
                                Joined
                            </th>
                            <th scope="col" class="px-4 py-3 text-right">
                                <span class="sr-only">Actions</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody data-test="team-members">
                        <TeamMemberRow
                            v-for="member in props.members.data"
                            :key="member.id"
                            :member="member"
                        />
                    </tbody>
                </table>
            </div>

            <div
                v-if="props.members.data.length === 0"
                class="border-t border-border px-4 py-12 text-center"
                data-test="team-empty-state"
            >
                <p class="font-medium">No members match these filters.</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    Try a different search or reset the filters.
                </p>
            </div>
        </div>

        <div
            v-if="props.members.total > 0"
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <p class="text-sm text-muted-foreground">
                Showing {{ props.members.from ?? 0 }}–{{
                    props.members.to ?? 0
                }}
                of {{ props.members.total }} members
            </p>

            <div class="flex items-center gap-2">
                <Button variant="outline" size="sm" as-child>
                    <Link
                        v-if="props.members.prev_page_url"
                        :href="props.members.prev_page_url"
                        preserve-scroll
                    >
                        Previous
                    </Link>
                    <span v-else class="opacity-50">Previous</span>
                </Button>
                <span class="text-sm text-muted-foreground">
                    Page {{ props.members.current_page }} of
                    {{ props.members.last_page }}
                </span>
                <Button variant="outline" size="sm" as-child>
                    <Link
                        v-if="props.members.next_page_url"
                        :href="props.members.next_page_url"
                        preserve-scroll
                    >
                        Next
                    </Link>
                    <span v-else class="opacity-50">Next</span>
                </Button>
            </div>
        </div>
    </div>
</template>
