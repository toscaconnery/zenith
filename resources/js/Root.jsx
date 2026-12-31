import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { Toaster } from 'sonner';
import Home from './pages/Home';
import Fishery from './pages/fishery/Fishery';
import FisheryPoolList from './pages/fishery/FisheryPoolList';
import FisheryPoolAdd from './pages/fishery/FisheryPoolAdd';
import FisheryPoolDetail from './pages/fishery/FisheryPoolDetail';
import FisheryPoolEdit from './pages/fishery/FisheryPoolEdit';
import FisheryFeedList from './pages/fishery/FisheryFeedList';
import FisheryFeedAdd from './pages/fishery/FisheryFeedAdd';
import FisheryFeedEdit from './pages/fishery/FisheryFeedEdit';
import FisheryFeedDetail from './pages/fishery/FisheryFeedDetail';
import FisheryCycleList from './pages/fishery/FisheryCycleList';
import FisheryCycleAdd from './pages/fishery/FisheryCycleAdd';
import FisheryCycleDetail from './pages/fishery/FisheryCycleDetail';
import FisheryPeriodList from './pages/fishery/FisheryPeriodList';
import FisheryPeriodAdd from './pages/fishery/FisheryPeriodAdd';
import FisheryPeriodDetail from './pages/fishery/FisheryPeriodDetail';
import FisheryUserProfile from './pages/fishery/FisheryUserProfile';
import FisheryUserUpdateProfile from './pages/fishery/FisheryUserUpdateProfile';
import FisheryUserUpdatePassword from './pages/fishery/FisheryUserUpdatePassword';
import AuthRegister from './pages/auth/AuthRegister';
import AuthLogin from './pages/auth/AuthLogin';
import RequireAuth from './components/RequireAuth';
import FisheryLaunch from './pages/FisheryLaunch';
import FisheryAssignUserToPool from './pages/fishery/FisheryAssignUserToPool';
import FisheryAssignUser from './pages/fishery/FisheryAssignUser';
import FisheryPoolConfigs from './pages/fishery/FisheryPoolConfigs';

import AuthForgotPassword from './pages/auth/AuthForgotPassword';
import AuthResetPassword from './pages/auth/AuthResetPassword';

export default function Root() {
    return (
        <BrowserRouter>
            <Toaster richColors position="top-right" />

            <Routes>
                <Route path="/" element={<Home />} />
                
                {/* <Route path="/about" element={<About />} /> */}

                {/* <Route path="/auth/register" element={<AuthRegister />} />
                <Route path="/auth/login" element={<AuthLogin />} /> */}


                {/* All /fishery/* pages are protected and only available to logged-in users */}
                <Route path="/fishery/launch" element={<FisheryLaunch />} />
                <Route path="/fishery/login" element={<AuthLogin />} />
                <Route path="/fishery/register" element={<AuthRegister />} />
                <Route path="/forgot-password" element={<AuthForgotPassword />} />
                <Route path="/reset-password" element={<AuthResetPassword />} />
                

                <Route path="/fishery" element={<RequireAuth />}>
                    <Route index element={<Fishery />} />
                    <Route path="pool" element={<FisheryPoolList />} />
                    <Route path="pool/list" element={<FisheryPoolList />} />
                    <Route path="pool/add" element={<FisheryPoolAdd />} />
                    <Route path="pool/edit/:id" element={<FisheryPoolEdit />} />
                    <Route path="pool/configs/:id" element={<FisheryPoolConfigs />} />
                    <Route path="pool/assign/:id" element={<FisheryAssignUser />} />
                    <Route path="pool/:id" element={<FisheryPoolDetail />} />

                    <Route path="feed" element={<FisheryFeedList />} />
                    <Route path="feed/list" element={<FisheryFeedList />} />
                    <Route path="feed/add" element={<FisheryFeedAdd />} />
                    <Route path="feed/edit/:id" element={<FisheryFeedEdit />} />
                    <Route path="feed/:id" element={<FisheryFeedDetail />} />

                    <Route path="cycle" element={<FisheryCycleList />} />
                    <Route path="cycle/add" element={<FisheryCycleAdd />} />
                    <Route path="cycle/:id" element={<FisheryCycleDetail />} />

                    <Route path="period" element={<FisheryPeriodList />} />
                    <Route path="period/list" element={<FisheryPeriodList />} />
                    <Route path="period/add" element={<FisheryPeriodAdd />} />
                    <Route path="period/:id" element={<FisheryPeriodDetail />} />
                    
                    
                    <Route path="user/profile" element={<FisheryUserProfile />} />
                    <Route path="user/update-profile" element={<FisheryUserUpdateProfile />} />
                    <Route path="user/update-password" element={<FisheryUserUpdatePassword />} />

                    <Route path="assign-user" element={<FisheryAssignUserToPool />} />
                    <Route path="assign" element={<FisheryAssignUser />} />
                    {/* FisheryAssignUser */}
                    
                    

                    {/* Unknown fishery paths fall back to the pool list */}
                    <Route path="*" element={<Navigate to="/fishery/pool" replace />} />

                </Route>

                {/* <Route path="/linky/shorten" element={<LinkyLinkShortener />} />
                <Route path="/linky/list" element={<LinkyList />} />
                <Route path="/ls/:shortCode" element={<LinkyAccess />} />
                <Route path="/expense-ledger" element={<ExpenseLedger />} />
                <Route path="/farm" element={<FarmList />} />
                <Route path="/farm/add" element={<FarmAdd />} />
                <Route path="/farm/edit/:id" element={<FarmEdit />} />
                <Route path="/farm/:id" element={<FarmDetail />} />

                <Route path="*" element={<NotFound />} /> */}
            </Routes>
        </BrowserRouter>
    );
}