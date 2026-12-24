<?php

namespace App\Providers;

use App\Models\AgriculturalMachinery;
use App\Models\AntiRabiesVaccination;
use App\Models\BackupFile;
use App\Models\ClimateRiskAssessment;
use App\Models\Farmer;
use App\Models\FarmerConversation;
use App\Models\FarmerPortalAccount;
use App\Models\FarmersCooperative;
use App\Models\FarmPlot;
use App\Models\GeneratedReport;
use App\Models\HarvestRecord;
use App\Models\LguAnnouncement;
use App\Models\MunicipalityBoundary;
use App\Models\MunicipalityProfile;
use App\Models\MunicipalityWebsite;
use App\Models\ParcelCropSeason;
use App\Models\RiceDistributionBatch;
use App\Models\RiceSeedDistribution;
use App\Models\SoilReferenceLayer;
use App\Models\User;
use App\Models\WaterSource;
use App\Modules\Assistant\Application\OfficeAssistant;
use App\Modules\Assistant\Contracts\OfficeRecordReader;
use App\Policies\AgriculturalMachineryPolicy;
use App\Policies\AntiRabiesVaccinationPolicy;
use App\Policies\BackupFilePolicy;
use App\Policies\ClimateRiskAssessmentPolicy;
use App\Policies\FarmerConversationPolicy;
use App\Policies\FarmerPolicy;
use App\Policies\FarmerPortalAccountPolicy;
use App\Policies\FarmersCooperativePolicy;
use App\Policies\FarmPlotPolicy;
use App\Policies\GeneratedReportPolicy;
use App\Policies\HarvestRecordPolicy;
use App\Policies\LguAnnouncementPolicy;
use App\Policies\MunicipalityBoundaryPolicy;
use App\Policies\MunicipalityProfilePolicy;
use App\Policies\MunicipalityWebsitePolicy;
use App\Policies\OfficeAssistantPolicy;
use App\Policies\ParcelCropSeasonPolicy;
use App\Policies\RiceDistributionBatchPolicy;
use App\Policies\RiceSeedDistributionPolicy;
use App\Policies\SoilReferenceLayerPolicy;
use App\Policies\UserPolicy;
use App\Policies\WaterSourcePolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        MunicipalityProfile::class => MunicipalityProfilePolicy::class,
        MunicipalityWebsite::class => MunicipalityWebsitePolicy::class,
        ClimateRiskAssessment::class => ClimateRiskAssessmentPolicy::class,
        OfficeAssistant::class => OfficeAssistantPolicy::class,
        OfficeRecordReader::class => OfficeAssistantPolicy::class,
        FarmerPortalAccount::class => FarmerPortalAccountPolicy::class,
        ParcelCropSeason::class => ParcelCropSeasonPolicy::class,
        AgriculturalMachinery::class => AgriculturalMachineryPolicy::class,
        Farmer::class => FarmerPolicy::class,
        FarmPlot::class => FarmPlotPolicy::class,
        HarvestRecord::class => HarvestRecordPolicy::class,
        GeneratedReport::class => GeneratedReportPolicy::class,
        MunicipalityBoundary::class => MunicipalityBoundaryPolicy::class,
        RiceSeedDistribution::class => RiceSeedDistributionPolicy::class,
        RiceDistributionBatch::class => RiceDistributionBatchPolicy::class,
        AntiRabiesVaccination::class => AntiRabiesVaccinationPolicy::class,
        FarmersCooperative::class => FarmersCooperativePolicy::class,
        BackupFile::class => BackupFilePolicy::class,
        User::class => UserPolicy::class,
        FarmerConversation::class => FarmerConversationPolicy::class,
        LguAnnouncement::class => LguAnnouncementPolicy::class,
        SoilReferenceLayer::class => SoilReferenceLayerPolicy::class,
        WaterSource::class => WaterSourcePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();
    }
}
