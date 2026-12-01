<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm, Head } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Generations', href: '/generations' },
            { title: 'New Image', href: '/generations/create' },
        ],
    },
});

const form = useForm({
    prompt: '',
    size: '1024x1024',
    quality: 'medium',
    reference_images: [] as string[],
});

const referenceImageUrl = ref('');
function addReferenceImage() {
    if (referenceImageUrl.value && form.reference_images.length < 4) {
        form.reference_images.push(referenceImageUrl.value);
        referenceImageUrl.value = '';
    }
}
function removeReferenceImage(index: number) {
    form.reference_images.splice(index, 1);
}

const estimatedCost = computed(() => {
    const PRICE_TEXT = 5.00;
    const PRICE_IMAGE = 10.00;
    const PRICE_OUTPUT = 40.00;

    const outputTokensTable: Record<string, Record<string, number>> = {
        '1024x1024': { low: 280, medium: 1100, high: 4300 },
        '1536x1024': { low: 420, medium: 1650, high: 6450 },
        '1024x1536': { low: 420, medium: 1650, high: 6450 },
    };

    const textTokens = Math.ceil((form.prompt.length || 0) / 4);
    const imageTokens = form.reference_images.length * 250;
    const outputTokens = outputTokensTable[form.size]?.[form.quality] || 1100;

    const providerUsd = 
        (textTokens / 1_000_000 * PRICE_TEXT) +
        (imageTokens / 1_000_000 * PRICE_IMAGE) +
        (outputTokens / 1_000_000 * PRICE_OUTPUT);

    const userUsd = providerUsd * 1.25;

    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 6
    }).format(userUsd);
});

function submit() {
    form.post('/generations');
}
</script>

<template>
    <Head title="Generate Image" />

    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 md:p-6 lg:max-w-4xl mx-auto w-full">
        
        <div class="mb-4">
            <h2 class="text-2xl font-bold tracking-tight text-foreground">Generate New Image</h2>
            <p class="text-muted-foreground mt-1">Configure your prompt and settings to generate an AI image.</p>
        </div>

        <div class="relative flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border bg-background p-6 shadow-sm">
            <form @submit.prevent="submit" class="space-y-8">
                
                <!-- Prompt -->
                <div class="space-y-2">
                    <Label for="prompt" class="text-base font-medium">Prompt</Label>
                    <p class="text-sm text-muted-foreground mb-2">Describe what you want to see. (Test keywords: [fail], [slow], [duplicate])</p>
                    <textarea 
                        id="prompt"
                        v-model="form.prompt" 
                        rows="4"
                        class="flex min-h-[100px] w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
                        required
                    ></textarea>
                    <InputError :message="form.errors.prompt" />
                </div>

                <!-- Size & Quality -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <Label for="size">Size</Label>
                        <select id="size" v-model="form.size" class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50">
                            <option value="1024x1024">1024x1024</option>
                            <option value="1536x1024">1536x1024</option>
                            <option value="1024x1536">1024x1536</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <Label for="quality">Quality</Label>
                        <select id="quality" v-model="form.quality" class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                </div>

                <!-- Reference Images -->
                <div class="space-y-2">
                    <Label>Reference Images (Max 4)</Label>
                    <div class="flex gap-2 mt-1">
                        <Input type="url" v-model="referenceImageUrl" placeholder="https://example.com/image.jpg" class="flex-1" />
                        <Button type="button" variant="secondary" @click="addReferenceImage" :disabled="form.reference_images.length >= 4">Add</Button>
                    </div>
                    <ul v-if="form.reference_images.length > 0" class="mt-4 space-y-2">
                        <li v-for="(url, index) in form.reference_images" :key="index" class="flex justify-between items-center text-sm bg-muted/50 p-3 rounded-md border border-border">
                            <span class="truncate mr-4 text-foreground">{{ url }}</span>
                            <Button type="button" variant="destructive" size="sm" @click="removeReferenceImage(index)">Remove</Button>
                        </li>
                    </ul>
                </div>

                <!-- Cost Estimate & Submit -->
                <div class="pt-6 border-t border-border flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex flex-col">
                        <span class="text-sm text-muted-foreground">Estimated Cost</span>
                        <span class="text-2xl font-bold text-foreground">{{ estimatedCost }}</span>
                    </div>
                    <Button type="submit" :disabled="form.processing" size="lg" class="w-full sm:w-auto">
                        Generate Image
                    </Button>
                </div>
            </form>
        </div>
    </div>
</template>
