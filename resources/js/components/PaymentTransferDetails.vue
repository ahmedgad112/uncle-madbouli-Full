<script setup lang="ts">
defineProps<{
    methodLabel?: string | null;
    accountNumber?: string | null;
    senderNumber?: string | null;
    reference?: string | null;
    proofUrl?: string | null;
}>();
</script>

<template>
    <div class="space-y-2 text-sm">
        <p v-if="methodLabel" class="font-bold text-brand-green">{{ methodLabel }}</p>
        <p v-if="accountNumber" class="text-brand-muted">
            حوّل على
            <span dir="ltr">{{ accountNumber }}</span>
        </p>
        <p v-if="senderNumber">
            <span class="text-xs font-semibold text-brand-muted">الرقم المحوّل منه</span>
            <span class="mt-0.5 block font-bold text-brand-green" dir="ltr">{{ senderNumber }}</span>
        </p>
        <p v-if="reference">
            <span class="text-xs font-semibold text-brand-muted">الرقم المرجعي</span>
            <span class="mt-0.5 block font-bold text-brand-green" dir="ltr">{{ reference }}</span>
        </p>
        <a
            v-if="proofUrl"
            :href="proofUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="mt-2 block"
        >
            <img
                :src="proofUrl"
                alt="صورة التحويل"
                class="max-h-56 w-full rounded-xl object-contain ring-1 ring-border/60"
            />
        </a>
    </div>
</template>
