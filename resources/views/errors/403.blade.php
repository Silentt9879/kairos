<x-error-page
    code="403"
    :label="__('Private')"
    :title="__('You cannot open this page')"
    :text="__('It may belong to another account, or the link may have expired.')"
    href="/dashboard"
    :button="__('Go to my dashboard')"
/>
