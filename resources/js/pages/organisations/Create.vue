<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import OrganisationController from '@/actions/App/Http/Controllers/OrganisationController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Create organisation',
                href: OrganisationController.create.url(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Create organisation" />

    <div class="mx-auto flex h-full max-w-xl flex-col justify-center">
        <Heading
            title="Create an organisation"
            description="Your organisation keeps your customers, projects and team in one place."
        />

        <Form
            v-bind="OrganisationController.store.form()"
            class="mt-6 space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Organisation name</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    required
                    autocomplete="organization"
                    placeholder="Acme Inc."
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    data-test="create-organisation-button"
                    >Create organisation</Button
                >
            </div>
        </Form>
    </div>
</template>
