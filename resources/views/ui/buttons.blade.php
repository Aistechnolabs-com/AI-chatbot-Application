@extends('layouts.master')

@section('title', 'Buttons')

@section('content')
<div class="row">
    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Buttons</h4>
                <p class="card-description">Add class <code>.btn-{color}</code> for different colors</p>
                <div class="template-demo">
                    <button type="button" class="btn-primary btn-fw">Primary</button>
                    <button type="button" class="btn-secondary btn-fw">Secondary</button>
                    <button type="button" class="btn-success btn-fw">Success</button>
                    <button type="button" class="btn-danger btn-fw">Danger</button>
                    <button type="button" class="btn-warning btn-fw">Warning</button>
                    <button type="button" class="btn-info btn-fw">Info</button>
                    <button type="button" class="btn-light btn-fw">Light</button>
                    <button type="button" class="btn-dark btn-fw">Dark</button>
                    <button type="button" class="btn-link btn-fw">Link</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Button sizes</h4>
                <p class="card-description">Add class <code>.btn-{size}</code> for different sizes</p>
                <div class="template-demo">
                    <button type="button" class="btn-primary btn-lg">Large</button>
                    <button type="button" class="btn-primary">Default</button>
                    <button type="button" class="btn-primary btn">Small</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Button states</h4>
                <p class="card-description">Add class <code>.btn-outline-{color}</code> for outline buttons</p>
                <div class="template-demo">
                    <button type="button" class="btn-outline-primary">Primary</button>
                    <button type="button" class="btn-outline-secondary">Secondary</button>
                    <button type="button" class="btn-outline-success">Success</button>
                    <button type="button" class="btn-outline-danger">Danger</button>
                    <button type="button" class="btn-outline-warning">Warning</button>
                    <button type="button" class="btn-outline-info">Info</button>
                    <button type="button" class="btn-outline-light">Light</button>
                    <button type="button" class="btn-outline-dark">Dark</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Gradient buttons</h4>
                <p class="card-description">Add class <code>.btn-gradient-{color}</code> for gradient buttons</p>
                <div class="template-demo">
                    <button type="button" class="btn-gradient-primary">Primary</button>
                    <button type="button" class="btn-gradient-secondary">Secondary</button>
                    <button type="button" class="btn-gradient-success">Success</button>
                    <button type="button" class="btn-gradient-danger">Danger</button>
                    <button type="button" class="btn-gradient-warning">Warning</button>
                    <button type="button" class="btn-gradient-info">Info</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
