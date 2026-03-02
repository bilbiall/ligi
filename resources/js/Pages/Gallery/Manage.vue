<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    images: { type: Array, default: () => [] },
});

const categoryForm = useForm({
    name: '',
    description: '',
});

const imageForm = useForm({
    category_id: '',
    title: '',
    caption: '',
    image: null,
});

const submitCategory = () => {
    categoryForm.post(route('gallery.categories.store'), {
        preserveScroll: true,
        onSuccess: () => {
            categoryForm.reset();
        },
    });
};

const submitImage = () => {
    imageForm.post(route('gallery.images.store'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            imageForm.reset();
            imageForm.category_id = '';
            imageForm.image = null;
        },
    });
};

const removeImage = (imageId) => {
    if (!confirm('Delete this image from gallery?')) {
        return;
    }

    imageForm.delete(route('gallery.images.destroy', imageId), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Gallery Management" />

    <AuthenticatedLayout>
        <div class="py-6">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <h1 class="text-2xl font-black text-emerald-900">Gallery Studio</h1>
                    <p class="mt-1 text-sm text-emerald-700">Create categories and upload images for the public futuristic gallery feed.</p>
                </section>

                <section class="grid gap-6 lg:grid-cols-2">
                    <article class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                        <h2 class="mb-4 text-lg font-black text-emerald-900">Create Category</h2>
                        <form class="space-y-3" @submit.prevent="submitCategory">
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Category Name</label>
                                <input v-model="categoryForm.name" type="text" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900" />
                                <p v-if="categoryForm.errors.name" class="mt-1 text-xs font-semibold text-red-500">{{ categoryForm.errors.name }}</p>
                            </div>
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Description</label>
                                <textarea v-model="categoryForm.description" rows="3" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900"></textarea>
                                <p v-if="categoryForm.errors.description" class="mt-1 text-xs font-semibold text-red-500">{{ categoryForm.errors.description }}</p>
                            </div>
                            <button type="submit" class="rounded-full bg-emerald-700 px-5 py-2 text-xs font-bold uppercase tracking-wide text-white hover:bg-emerald-600" :disabled="categoryForm.processing">
                                {{ categoryForm.processing ? 'Saving...' : 'Create Category' }}
                            </button>
                        </form>
                    </article>

                    <article class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                        <h2 class="mb-4 text-lg font-black text-emerald-900">Upload Image</h2>
                        <form class="space-y-3" @submit.prevent="submitImage">
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Category</label>
                                <select v-model="imageForm.category_id" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900">
                                    <option value="">Select category</option>
                                    <option v-for="category in categories" :key="`upload-cat-${category.id}`" :value="category.id">{{ category.name }}</option>
                                </select>
                                <p v-if="imageForm.errors.category_id" class="mt-1 text-xs font-semibold text-red-500">{{ imageForm.errors.category_id }}</p>
                            </div>

                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Title</label>
                                <input v-model="imageForm.title" type="text" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900" />
                            </div>

                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Caption</label>
                                <textarea v-model="imageForm.caption" rows="2" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900"></textarea>
                            </div>

                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Image File</label>
                                <input type="file" accept="image/*" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900" @change="imageForm.image = $event.target.files[0]" />
                                <p v-if="imageForm.errors.image" class="mt-1 text-xs font-semibold text-red-500">{{ imageForm.errors.image }}</p>
                            </div>

                            <button type="submit" class="rounded-full bg-emerald-700 px-5 py-2 text-xs font-bold uppercase tracking-wide text-white hover:bg-emerald-600" :disabled="imageForm.processing">
                                {{ imageForm.processing ? 'Uploading...' : 'Upload Image' }}
                            </button>
                        </form>
                    </article>
                </section>

                <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-3 text-lg font-black text-emerald-900">Categories</h2>
                    <div class="flex flex-wrap gap-2">
                        <span v-for="category in categories" :key="`cat-pill-${category.id}`" class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                            {{ category.name }} · {{ category.images_count }}
                        </span>
                    </div>
                </section>

                <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-3 text-lg font-black text-emerald-900">Uploaded Images</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        <article v-for="image in images" :key="`gallery-item-${image.id}`" class="overflow-hidden rounded-xl border border-emerald-200">
                            <img :src="image.image_url" :alt="image.title || 'Gallery image'" class="h-40 w-full object-cover" />
                            <div class="space-y-1 p-3">
                                <p class="line-clamp-1 text-sm font-semibold text-emerald-900">{{ image.title || 'Untitled Image' }}</p>
                                <p class="text-[11px] font-semibold text-emerald-700">{{ image.category?.name || 'Category' }} · {{ image.created_at }}</p>
                                <p class="line-clamp-2 text-xs text-emerald-700">{{ image.caption || 'No caption' }}</p>
                                <button type="button" class="mt-1 rounded-md border border-red-200 bg-red-50 px-2 py-1 text-[11px] font-semibold text-red-700 hover:bg-red-100" @click="removeImage(image.id)">
                                    Delete
                                </button>
                            </div>
                        </article>
                    </div>
                    <p v-if="images.length === 0" class="text-sm text-emerald-700">No gallery images uploaded yet.</p>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.line-clamp-1 {
    display: -webkit-box;
    line-clamp: 1;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-2 {
    display: -webkit-box;
    line-clamp: 2;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
