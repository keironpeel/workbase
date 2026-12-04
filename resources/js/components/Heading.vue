<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
    class?: HTMLAttributes['class'];
};

const props = withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header
        :class="
            cn(props.variant === 'small' ? '' : 'mb-8 space-y-0.5', props.class)
        "
    >
        <h2
            :class="
                props.variant === 'small'
                    ? 'mb-0.5 text-base font-medium'
                    : 'text-xl font-semibold tracking-tight'
            "
        >
            {{ props.title }}
        </h2>
        <p v-if="props.description" class="text-sm text-muted-foreground">
            {{ props.description }}
        </p>
    </header>
</template>
