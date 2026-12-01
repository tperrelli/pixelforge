<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm, Head, usePage, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { AlertCircle, Wallet } from '@lucide/vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Generations', href: '/generations' },
            { title: 'New Image', href: '/generations/create' },
        ],
    },
});

const page = usePage();
const userBalanceUsd = computed(() => {
    // Access balance_nano from the shared auth user prop
    const raw = (page.props.auth as any).user.balance_nano || 0;
    return raw / 1_000_000_000;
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

const estimatedCostValue = computed(() => {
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

    return providerUsd * 1.25;
});

const estimatedCostFormatted = computed(() => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 6
    }).format(estimatedCostValue.value);
});

const hasInsufficientBalance = computed(() => {
    return estimatedCostValue.value > userBalanceUsd.value;
});

function submit() {
    if (hasInsufficientBalance.value) return;
    form.post('/generations');
}
</script>

<template>
    <Head title="Generate Image" />

    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 md:p-6 lg:max-w-4xl mx-auto w-full">
        
        <div class="mb-4 flex justify-between items-end">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-foreground">Generate New Image</h2>
                <p class="text-muted-foreground mt-1">Configure your prompt and settings to generate an AI image.</p>
            </div>
            <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 bg-muted/50 rounded-lg border border-border">
                <Wallet class="w-4 h-4 text-muted-foreground" />
                <span class="text-xs font-medium text-muted-foreground">Balance:</span>
                <span class="text-sm font-bold text-foreground">${{ userBalanceUsd.toFixed(2) }}</span>
            </div>
        </div>

        <div class="relative flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border bg-background p-6 shadow-sm">
            <form @submit.prevent="submit" class="space-y-8">
                
                <div v-if="form.errors.error" class="p-4 bg-destructive/10 border border-destructive/20 rounded-lg text-destructive text-sm flex items-center gap-3">
                    <AlertCircle class="w-5 h-5" />
                    {{ form.errors.error }}
                </div>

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
                        <span class="text-2xl font-bold" :class="hasInsufficientBalance ? 'text-destructive' : 'text-foreground'">
                            {{ estimatedCostFormatted }}
                        </span>
                        <p v-if="hasInsufficientBalance" class="text-xs text-destructive font-medium mt-1 flex items-center gap-1">
                            <AlertCircle class="w-3 h-3" />
                            Insufficient credits to generate this image.
                        </p>
                    </div>
                    
                    <div class="flex flex-col sm:items-end gap-2">
                        <Button type="submit" :disabled="form.processing || hasInsufficientBalance" size="lg" class="w-full sm:w-auto">
                            Generate Image
                        </Button>
                        <Link v-if="hasInsufficientBalance" href="/generations" class="text-xs text-indigo-600 hover:underline font-medium text-center">
                            Go to Gallery to Buy Credits
                        </Link>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
