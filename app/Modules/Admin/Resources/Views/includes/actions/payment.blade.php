<el-tooltip content="Payments" placement="top" effect="light">
    <a href="{{ $route }}"
       title="{{ $title ?? ''}}"
       class="btn btn-success btn-money payments-icon">
        <svg width="16" height="16" aria-hidden="true"><use href="#action-icon-payment"></use></svg>
    </a>
</el-tooltip>
