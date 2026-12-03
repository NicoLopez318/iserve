<dialog id="transaction-review" class="sfu-review-dialog" open data-auto-open aria-labelledby="sfu-review-title">
    <a class="close-dialog" href="{{ request()->fullUrlWithoutQuery(['review', 'report']) }}" aria-label="Close application review">×</a>
    @include('workspace.sfu-review-panel')
</dialog>
