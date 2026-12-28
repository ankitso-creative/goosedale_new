@extends('admin.layouts.app')
@section('title','Event dates')
@section('content')
@include('admin.components.asset-form',['routeName'=>'admin.booking-places','moduleTitle'=>'Event dates','isBooking'=>true])
@endsection