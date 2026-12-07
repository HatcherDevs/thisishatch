class ProjectImagesCrop {
    cropper = null

    constructor() {
        $(document)
            .on('click', '[data-bb-toggle="project-image-crop"]', (event) => {
                event.preventDefault()

                const button = $(event.currentTarget)
                const imageItem = button.closest('.gallery-image-item-handler')
                const gallery = button.closest('.gallery-images-wrapper')
                const modal = gallery.find('.project-image-crop-modal')
                const source = imageItem.find('.preview-image').attr('src')

                if (!source) {
                    return
                }

                modal.data('image-item', imageItem)
                modal.data('gallery-wrapper', gallery)
                modal.find('.project-image-crop-target').attr('src', source)
                modal.appendTo(document.body).modal('show')
            })
            .on('change', '.project-image-crop-ratio', (event) => {
                const modal = $(event.currentTarget).closest('.project-image-crop-modal')

                this.applyCropRatio(modal)
            })
            .on('input', '.project-image-crop-width, .project-image-crop-height', (event) => {
                const modal = $(event.currentTarget).closest('.project-image-crop-modal')

                modal.find('.project-image-crop-ratio').val('custom')
                this.applyCropRatio(modal, true)
            })
            .on('shown.bs.modal', '.project-image-crop-modal', (event) => {
                const modal = $(event.currentTarget)
                const image = modal.find('.project-image-crop-target')[0]
                const initializeCropper = () => {
                    this.destroyCropper()
                    this.cropper = new Cropper(image, {
                        viewMode: 1,
                        autoCropArea: 1,
                        responsive: true,
                        ready: () => this.applyCropRatio(modal),
                    })
                }

                if (image.complete && image.naturalWidth > 0) {
                    initializeCropper()
                } else {
                    $(image).one('load', initializeCropper)
                }
            })
            .on('click', '[data-bb-toggle="project-image-crop-save"]', (event) => {
                event.preventDefault()

                if (!this.cropper) {
                    return
                }

                const button = $(event.currentTarget)
                const modal = button.closest('.project-image-crop-modal')
                const source = modal.find('.project-image-crop-target').attr('src')
                const widthValue = modal.find('.project-image-crop-width').val()
                const heightValue = modal.find('.project-image-crop-height').val()
                const width = Number(widthValue)
                const height = Number(heightValue)
                const hasCustomSize = widthValue !== '' || heightValue !== ''

                if (
                    (widthValue === '') !== (heightValue === '') ||
                    (hasCustomSize && (!Number.isInteger(width) || !Number.isInteger(height) || width < 1 || height < 1 || width > 4096 || height > 4096))
                ) {
                    Botble.showError(modal.find('.project-image-crop-messages').data('size-error'))

                    return
                }

                const extension = source.split('?')[0].split('.').pop().toLowerCase()
                const mimeType = ['png', 'gif', 'webp', 'avif'].includes(extension) ? 'image/png' : 'image/jpeg'
                const filename = `project-image-crop-${Date.now()}.${mimeType === 'image/png' ? 'png' : 'jpg'}`
                const canvasOptions = {
                    maxWidth: 4096,
                    maxHeight: 4096,
                    imageSmoothingQuality: 'high',
                }

                if (hasCustomSize) {
                    canvasOptions.width = width
                    canvasOptions.height = height
                }

                const canvas = this.cropper.getCroppedCanvas(canvasOptions)

                if (!canvas) {
                    return
                }

                canvas.toBlob((blob) => {
                    if (!blob) {
                        return
                    }

                    const formData = new FormData()
                    formData.append('upload', blob, filename)
                    formData.append('_token', $('meta[name="csrf-token"]').attr('content'))

                    $httpClient
                        .make()
                        .withButtonLoading(button)
                        .post(modal.find('.project-image-crop-upload-url').val(), formData)
                        .then(({ data }) => {
                            if (data.uploaded !== 1 || !data.url) {
                                Botble.showError(modal.find('.project-image-crop-messages').data('error-message'))

                                return
                            }

                            const imageItem = modal.data('image-item')
                            imageItem.find('.image-data').val(data.url).trigger('change')
                            imageItem.find('.preview-image').attr('src', data.url).show()

                            Botble.showSuccess(modal.find('.project-image-crop-messages').data('success-message'))
                            modal.modal('hide')
                        })
                        .catch((error) => {
                            Botble.showError(
                                error.response?.data?.message ||
                                modal.find('.project-image-crop-messages').data('error-message')
                            )
                        })
                }, mimeType, mimeType === 'image/jpeg' ? 0.9 : undefined)
            })
            .on('hidden.bs.modal', '.project-image-crop-modal', (event) => {
                this.destroyCropper()

                const modal = $(event.currentTarget)
                const gallery = modal.data('gallery-wrapper')

                if (gallery?.length) {
                    modal.appendTo(gallery)
                }
            })
    }

    destroyCropper() {
        if (this.cropper) {
            this.cropper.destroy()
            this.cropper = null
        }
    }

    applyCropRatio(modal, customRatio = false) {
        if (!this.cropper) {
            return
        }

        const ratioSelect = modal.find('.project-image-crop-ratio')
        const ratioValue = ratioSelect.val()
        const widthInput = modal.find('.project-image-crop-width')
        const heightInput = modal.find('.project-image-crop-height')
        const width = Number.parseInt(widthInput.val(), 10)
        const height = Number.parseInt(heightInput.val(), 10)
        let aspectRatio

        if (ratioValue === 'free') {
            if (!customRatio) {
                widthInput.val('')
                heightInput.val('')
            }

            this.cropper.setAspectRatio(Number.NaN)

            return
        }

        if (ratioValue === 'original') {
            const image = modal.find('.project-image-crop-target')[0]
            aspectRatio = image.naturalWidth / image.naturalHeight
        } else if (ratioValue === 'custom') {
            aspectRatio = width > 0 && height > 0 ? width / height : Number.NaN
        } else {
            aspectRatio = Number.parseFloat(ratioValue)
        }

        if (!Number.isFinite(aspectRatio) || aspectRatio <= 0) {
            this.cropper.setAspectRatio(Number.NaN)

            return
        }

        if (!customRatio && ratioValue !== 'custom') {
            if (width > 0 || height > 0) {
                const targetWidth = width > 0 ? width : Math.round(height * aspectRatio)
                const targetHeight = Math.round(targetWidth / aspectRatio)
                const scale = Math.min(1, 4096 / targetWidth, 4096 / targetHeight)

                widthInput.val(Math.max(1, Math.round(targetWidth * scale)))
                heightInput.val(Math.max(1, Math.round(targetHeight * scale)))
            }
        }

        this.cropper.setAspectRatio(aspectRatio)
    }
}

$(() => {
    new ProjectImagesCrop()
})