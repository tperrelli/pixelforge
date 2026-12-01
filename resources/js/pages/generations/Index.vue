<script setup lang="ts">
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import InputError from '@/components/InputError.vue';
import { Loader2, AlertCircle, CheckCircle2, Clock, Sparkles } from '@lucide/vue';
import { toast } from 'vue-sonner';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Generations', href: '/generations' },
        ],
    },
});

const props = defineProps<{
    generations: Array<{
        id: string;
        prompt: string;
        size: string;
        quality: string;
        status: string;
        estimated_cost: string;
        actual_cost: string;
        image_url: string | null;
        error_message: string | null;
        created_at: string;
    }>;
    balance: string;
}>();

// Flash Messages Handling via Toast
const page = usePage();
watch(() => page.props.flash, (flash: any) => {
    if (flash?.success) {
        toast.success(flash.success);
    }
    if (flash?.error) {
        toast.error(flash.error);
    }
}, { immediate: true, deep: true });

// Buy Credits Form
const buyForm = useForm({
    amount: 10,
});
const isBuying = ref(false);

function buyCredits() {
    buyForm.post('/balance/add', {
        preserveScroll: true,
        onSuccess: () => {
            isBuying.value = false;
        }
    });
}

// Poll for updates every 3 seconds
let interval: ReturnType<typeof setInterval>;
onMounted(() => {
    interval = setInterval(() => {
        router.reload({ only: ['generations', 'balance'], preserveScroll: true });
    }, 3000);
});

onUnmounted(() => {
    clearInterval(interval);
});
</script>

<template>
    <Head title="Gallery" />

    <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4 md:p-6 w-full max-w-[1600px] mx-auto">
        
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-background p-4 rounded-xl border border-border shadow-sm">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-foreground flex items-center gap-2">
                    <Sparkles class="w-6 h-6 text-indigo-500" />
                    My Gallery
                </h2>
                <p class="text-muted-foreground mt-1 text-sm">Your AI generated images collection.</p>
            </div>
            
            <div class="flex flex-wrap items-center gap-4">
                <div class="px-3 py-1.5 flex items-center gap-2 bg-muted/50 rounded-lg border border-border">
                    <span class="text-sm text-muted-foreground">Balance:</span>
                    <span class="text-sm font-bold text-foreground">{{ balance }}</span>
                </div>
                
                <div class="flex items-center gap-2">
                    <Input v-model.number="buyForm.amount" type="number" min="1" class="w-20 h-9" placeholder="$" />
                    <Button @click="buyCredits" :disabled="buyForm.processing" variant="secondary" size="sm" class="h-9">
                        Buy Credits
                    </Button>
                </div>

                <Link href="/generations/create">
                    <Button size="sm" class="h-9">New Image</Button>
                </Link>
            </div>
        </div>
        <InputError :message="buyForm.errors.amount" />

        <!-- Gallery Grid Section -->
        <div v-if="generations.length === 0" class="flex flex-col items-center justify-center min-h-[50vh] rounded-xl border border-dashed border-border bg-muted/20 text-center">
            <Sparkles class="w-12 h-12 text-muted-foreground mb-4 opacity-50" />
            <h3 class="text-lg font-medium text-foreground mb-2">No generations yet</h3>
            <p class="text-muted-foreground mb-6">Create your first AI masterpiece to fill this gallery.</p>
            <Link href="/generations/create">
                <Button variant="outline">Start Generating</Button>
            </Link>
        </div>
            
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            <div v-for="gen in generations" :key="gen.id" 
                class="group flex flex-col rounded-xl border border-border bg-background shadow-sm overflow-hidden transition-all hover:shadow-md">
                
                <!-- Image Hero Area -->
                <div class="relative aspect-square w-full bg-muted border-b border-border overflow-hidden flex items-center justify-center">
                    
                    <img v-if="gen.image_url" :src="gen.image_url" :alt="gen.prompt" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" />
                    
                    <div v-else-if="gen.status === 'processing' || gen.status === 'queued'" class="flex flex-col items-center justify-center text-muted-foreground">
                        <Loader2 class="w-8 h-8 animate-spin mb-2 text-indigo-500" />
                        <span class="text-xs uppercase font-medium tracking-wider">{{ gen.status }}</span>
                    </div>

                    <div v-else-if="gen.status === 'failed'" class="flex flex-col items-center justify-center text-destructive/70">
                        <AlertCircle class="w-8 h-8 mb-2" />
                        <span class="text-xs uppercase font-medium tracking-wider">Failed</span>
                    </div>

                    <!-- Status Badge Overlay -->
                    <div class="absolute top-3 right-3">
                        <Badge :variant="gen.status === 'succeeded' ? 'default' : (gen.status === 'failed' ? 'destructive' : 'secondary')" class="shadow-sm">
                            <span v-if="gen.status === 'succeeded'" class="flex items-center gap-1"><CheckCircle2 class="w-3 h-3" /> Done</span>
                            <span v-else-if="gen.status === 'failed'" class="flex items-center gap-1"><AlertCircle class="w-3 h-3" /> Failed</span>
                            <span v-else class="flex items-center gap-1"><Clock class="w-3 h-3" /> {{ gen.status }}</span>
                        </Badge>
                    </div>
                </div>

                <!-- Info Area -->
                <div class="p-4 flex flex-col flex-1">
                    <p class="text-sm font-medium text-foreground line-clamp-3 mb-4 flex-1" :title="gen.prompt">
                        "{{ gen.prompt }}"
                    </p>
                    
                    <div v-if="gen.error_message" class="mb-4 p-2 text-xs text-destructive bg-destructive/10 rounded border border-destructive/20 line-clamp-2">
                        {{ gen.error_message }}
                    </div>
                    
                    <div class="flex items-center justify-between mt-auto pt-4 border-t border-border/50 text-xs">
                        <div class="text-muted-foreground">
                            {{ gen.size }} &bull; {{ gen.quality }}
                        </div>
                        
                        <TooltipProvider>
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <div class="font-medium cursor-help" :class="gen.status === 'succeeded' ? 'text-emerald-600 dark:text-emerald-500' : 'text-foreground'">
                                        {{ gen.status === 'succeeded' ? gen.actual_cost : gen.estimated_cost }}
                                    </div>
                                </TooltipTrigger>
                                <TooltipContent>
                                    <p v-if="gen.status === 'succeeded'">Final charged price.</p>
                                    <p v-else>Estimated price. Final price is calculated upon completion.</p>
                                </TooltipContent>
                            </Tooltip>
                        </TooltipProvider>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
