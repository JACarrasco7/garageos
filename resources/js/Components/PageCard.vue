<script setup lang="ts">
import Card from '@/Components/ui/card/Card.vue';
import CardHeader from '@/Components/ui/card/CardHeader.vue';
import CardTitle from '@/Components/ui/card/CardTitle.vue';
import CardContent from '@/Components/ui/card/CardContent.vue';
import CardFooter from '@/Components/ui/card/CardFooter.vue';

defineProps<{
    title?: string;
    className?: string;
}>();
</script>

<template>
    <div :class="['panel flex flex-col', className]">
        <Card class="flex flex-1 flex-col border-0 bg-transparent shadow-none">
            <!-- Quien usa el slot `title` trae su propio CardHeader y CardContent, con sus márgenes. -->
            <slot name="title">
                <CardHeader v-if="title" class="p-5 pb-3">
                    <CardTitle>{{ title }}</CardTitle>
                </CardHeader>
            </slot>
            <CardContent :class="['flex-1', $slots.title ? 'p-0' : 'p-5 pt-0']">
                <slot />
            </CardContent>
            <CardFooter v-if="$slots.footer" class="p-5 pt-0">
                <slot name="footer" />
            </CardFooter>
        </Card>
    </div>
</template>
