<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SettingsOrganisationController from '@/actions/App/Http/Controllers/Settings/OrganisationController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/organisation';
import { index as teamIndex } from '@/routes/team';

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

const page = usePage();
const organisation = computed(() => page.props.organisation.current);
const canUpdate = computed(() => page.props.organisation.can.update);
const canManageTeam = computed(() => page.props.organisation.can.view_team);
</script>

<template>
    <Head title="Organisation settings" />

    <h1 class="sr-only">Organisation settings</h1>

    <div class="flex flex-col space-y-12">
        <div class="flex flex-col space-y-6">
            <Heading
                variant="small"
                title="Organisation"
                description="Your organisation's name and address"
            />

            <Form
                v-if="canUpdate"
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
                        :default-value="organisation?.name ?? ''"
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
                        :default-value="organisation?.slug ?? ''"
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

            <div v-else class="space-y-4">
                <dl
                    class="divide-y divide-border rounded-md border border-border"
                >
                    <div class="p-4">
                        <dt class="text-sm font-medium text-muted-foreground">
                            Name
                        </dt>
                        <dd class="mt-1 text-sm">
                            {{ organisation?.name }}
                        </dd>
                    </div>
                    <div class="p-4">
                        <dt class="text-sm font-medium text-muted-foreground">
                            Slug
                        </dt>
                        <dd class="mt-1 text-sm">
                            {{ organisation?.slug }}
                        </dd>
                    </div>
                </dl>
                <p class="text-sm text-muted-foreground">
                    Only organisation owners can change these settings.
                </p>
            </div>
        </div>

        <div v-if="canManageTeam" class="flex flex-col space-y-3">
            <Heading
                variant="small"
                title="Team"
                description="Roles and team assignments are managed separately"
            />
            <p class="text-sm text-muted-foreground">
                Manage roles, team leads and member access on the
                <Link
                    :href="teamIndex()"
                    class="font-medium text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                >
                    Team page
                </Link>
                .
            </p>
        </div>
    </div>
</template>
